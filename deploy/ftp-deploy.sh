#!/bin/bash
# Upload isi folder build (branch production) ke hosting via FTP/FTPS memakai lftp.
# - Pertama kali: mirror penuh (paralel).
# - Berikutnya: hanya file yang berubah sejak revisi terakhir yang ter-upload (dicatat di .deploy-rev di server).
# Env: FTP_SERVER FTP_USERNAME FTP_PASSWORD [FTP_SERVER_DIR=koperasi/] [FTP_PROTOCOL=ftps]
set -euo pipefail
BUILD_DIR="${1:?folder build}"
REMOTE_DIR="${FTP_SERVER_DIR:-koperasi/}"; REMOTE_DIR="${REMOTE_DIR%/}"
PROTO="${FTP_PROTOCOL:-ftps}"
cd "$BUILD_DIR"
HEAD_REV="$(git rev-parse HEAD)"

SETTINGS="set net:max-retries 3; set net:timeout 30; set net:reconnect-interval-base 5; set ftp:passive-mode true; set cmd:fail-exit true;"
if [ "$PROTO" = "ftps" ]; then
  # Data terenkripsi. Sertifikat tidak diverifikasi karena host FTP shared hosting
  # sering memakai sertifikat atas nama server, bukan nama domain Anda.
  SETTINGS="$SETTINGS set ftp:ssl-force true; set ftp:ssl-protect-data true; set ftp:ssl-protect-list true; set ssl:verify-certificate false;"
else
  SETTINGS="$SETTINGS set ftp:ssl-allow false;"
fi

ftp_run() { lftp -u "$FTP_USERNAME,$FTP_PASSWORD" -e "$SETTINGS $1; bye" "$FTP_SERVER"; }

# Revisi yang terakhir ter-upload
OLD_REV="$(lftp -u "$FTP_USERNAME,$FTP_PASSWORD" -e "$SETTINGS set cmd:fail-exit false; cat \"$REMOTE_DIR/.deploy-rev\"; bye" "$FTP_SERVER" 2>/dev/null | tr -dc '0-9a-f' | head -c 40 || true)"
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
  lftp -u "$FTP_USERNAME,$FTP_PASSWORD" -e "$SETTINGS source \"$CMDS.l\"; bye" "$FTP_SERVER"
else
  echo "Upload penuh (pertama kali)..."
  ftp_run "mkdir -pf \"$REMOTE_DIR\"; mirror -R --parallel=10 --no-perms --verbose=1 --exclude-glob .git/ ./ \"$REMOTE_DIR/\""
fi

echo "$HEAD_REV" > /tmp/.deploy-rev
ftp_run "put -O \"$REMOTE_DIR\" /tmp/.deploy-rev"
echo "Upload selesai."
