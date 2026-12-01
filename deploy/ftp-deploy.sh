#!/bin/bash
# Upload isi folder build (branch production) ke hosting via FTP/FTPS memakai lftp.
# - Pertama kali: mirror penuh (paralel).
# - Berikutnya: hanya file yang berubah sejak revisi terakhir yang ter-upload (dicatat di .deploy-rev di server).
# Env: FTP_SERVER FTP_USERNAME FTP_PASSWORD [FTP_SERVER_DIR=koperasi/] [FTP_PROTOCOL=ftps]
set -euo pipefail
BUILD_DIR="${1:?folder build}"
REMOTE_DIR="${FTP_SERVER_DIR:-koperasi/}"; REMOTE_DIR="${REMOTE_DIR%/}"
PROTO="${FTP_PROTOCOL:-ftps}"
VERIFY="${FTP_VERIFY_CERT:-false}"   # set variable repo FTP_VERIFY_CERT=true setelah cek sertifikat di log lulus
cd "$BUILD_DIR"
HEAD_REV="$(git rev-parse HEAD)"

SETTINGS="set net:max-retries 4; set net:timeout 40; set net:reconnect-interval-base 10; set net:reconnect-interval-max 60; set ftp:passive-mode true; set cmd:fail-exit true;"
if [ "$PROTO" = "ftps" ]; then
  # Data terenkripsi. Verifikasi sertifikat (mencegah penyadapan password FTP) aktif bila FTP_VERIFY_CERT=true.
  # Default belum aktif karena host FTP shared hosting kadang memakai sertifikat atas nama server lain.
  SETTINGS="$SETTINGS set ftp:ssl-force true; set ftp:ssl-protect-data true; set ftp:ssl-protect-list true; set ssl:verify-certificate $VERIFY;"
else
  SETTINGS="$SETTINGS set ftp:ssl-allow false;"
fi

ftp_run() { lftp -u "$FTP_USERNAME,$FTP_PASSWORD" -e "$SETTINGS $1; bye" "$FTP_SERVER"; }

# Coba perintah sampai 3 kali (jeda 30 & 60 detik) bila koneksi ke hosting sedang terganggu
retry() {
  local n=1
  until "$@"; do
    if [ $n -ge 3 ]; then echo "Gagal setelah $n percobaan."; return 1; fi
    echo "Koneksi FTP bermasalah, mencoba lagi dalam $((n * 30)) detik..."; sleep $((n * 30)); n=$((n + 1))
  done
}

# Pastikan server FTP bisa dihubungi sebelum memutuskan apa pun
diagnosa() {
  echo "=== Diagnosa koneksi FTP (password disamarkan oleh lftp) ==="
  timeout 60 lftp -d -u "$FTP_USERNAME,$FTP_PASSWORD" -e "set net:max-retries 1; set net:timeout 20; $([ "$PROTO" = ftps ] && echo 'set ftp:ssl-force true; set ssl:verify-certificate false;') cls -1 .; bye" "$FTP_SERVER" 2>&1 \
    | grep -vi 'PASS ' | head -40 || true
  echo "=== Kemungkinan penyebab: IP GitHub diblokir firewall hosting (cPHulk/CSF), password FTP berubah, atau FTPS ditolak (coba variable FTP_PROTOCOL=ftp) ==="
}
# Cek apakah sertifikat FTPS server valid untuk nama host ini (hanya laporan, tidak menggagalkan deploy)
if [ "$PROTO" = "ftps" ] && [ "$VERIFY" != "true" ]; then
  if timeout 60 lftp -u "$FTP_USERNAME,$FTP_PASSWORD" -e "set net:max-retries 1; set net:timeout 20; set ftp:ssl-force true; set ssl:verify-certificate true; cls -1 . >/dev/null; bye" "$FTP_SERVER" >/dev/null 2>&1; then
    echo "CEK SERTIFIKAT FTPS: VALID -> aman mengaktifkan verifikasi (variable repo FTP_VERIFY_CERT=true)."
  else
    echo "CEK SERTIFIKAT FTPS: TIDAK VALID untuk host '$FTP_SERVER' -> verifikasi belum bisa diaktifkan (coba isi FTP_SERVER dengan nama host server cPanel)."
  fi
fi

retry ftp_run "cls -1 . >/dev/null" || { echo "Server FTP tidak bisa dihubungi. Upload dibatalkan (tidak ada file yang berubah)."; diagnosa; exit 1; }

# Revisi yang terakhir ter-upload (file tidak ada = belum pernah deploy)
read_rev() { lftp -u "$FTP_USERNAME,$FTP_PASSWORD" -e "$SETTINGS set cmd:fail-exit false; cat \"$REMOTE_DIR/.deploy-rev\"; bye" "$FTP_SERVER" 2>/dev/null | tr -dc '0-9a-f' | head -c 40; }
OLD_REV="$(read_rev || true)"
[ -z "$OLD_REV" ] && OLD_REV="$(sleep 10; read_rev || true)"
echo "Revisi di server : ${OLD_REV:-<belum ada>}"
echo "Revisi sekarang  : $HEAD_REV"

if [ -n "$OLD_REV" ] && git cat-file -e "$OLD_REV^{commit}" 2>/dev/null; then
  if [ "$OLD_REV" = "$HEAD_REV" ]; then echo "Server sudah terbaru."; exit 0; fi
  CMDS="$(mktemp)"
  git diff --name-status --no-renames "$OLD_REV" "$HEAD_REV" | while IFS=$'\t' read -r st path; do
    case "$path" in .git/*) continue;; esac
    if [ "$st" = "D" ]; then
      echo "rm -f \"$REMOTE_DIR/$path\"" >> "$CMDS"
    else
      d="$(dirname "$path")"
      [ "$d" != "." ] && echo "mkdir -pf \"$REMOTE_DIR/$d\"" >> "$CMDS"
      echo "put -O \"$REMOTE_DIR/$d\" \"$path\"" >> "$CMDS"
    fi
  done
  echo "File berubah: $(grep -c '^put' "$CMDS" || true), dihapus: $(grep -c '^rm' "$CMDS" || true)"
  { echo "set cmd:fail-exit false"; cat "$CMDS"; } > "$CMDS.l"
  retry lftp -u "$FTP_USERNAME,$FTP_PASSWORD" -e "$SETTINGS source \"$CMDS.l\"; bye" "$FTP_SERVER"
else
  echo "Upload penuh (pertama kali)..."
  # paralel 4: aman untuk batas koneksi FTP per pengguna di shared hosting; --only-newer agar percobaan ulang melanjutkan
  retry ftp_run "mkdir -pf \"$REMOTE_DIR\"; mirror -R --parallel=4 --no-perms --only-newer --verbose=1 --exclude-glob .git/ ./ \"$REMOTE_DIR/\""
fi

echo "$HEAD_REV" > /tmp/.deploy-rev
retry ftp_run "put -O \"$REMOTE_DIR\" /tmp/.deploy-rev"
echo "Upload selesai."
