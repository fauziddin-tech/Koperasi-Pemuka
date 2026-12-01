#!/bin/bash
# Skrip deploy untuk cPanel (dipanggil dari .cpanel.yml).
# Aman dijalankan berulang kali.
set -e
cd "$(dirname "$0")/.."
APP_DIR="$(pwd)"
echo "== Deploy Koperasi di $APP_DIR"

# 1. Cari PHP CLI >= 8.2 (lokasi berbeda-beda antar hosting cPanel/CloudLinux)
PHP=""
for c in "$PHP_BIN" /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php \
         /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php /usr/local/bin/php /usr/bin/php php; do
  [ -z "$c" ] && continue
  if command -v "$c" >/dev/null 2>&1 && "$c" -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' 2>/dev/null; then PHP="$c"; break; fi
done
if [ -z "$PHP" ]; then echo "!! PHP 8.2+ tidak ditemukan. Aktifkan PHP 8.2/8.3 di MultiPHP Manager."; exit 1; fi
echo "-- PHP: $PHP ($($PHP -r 'echo PHP_VERSION;'))"

if [ ! -f vendor/autoload.php ]; then
  echo "!! Folder vendor tidak ada. Pastikan cPanel memakai branch 'production', bukan 'main'."; exit 1
fi

# 2. File .env
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs storage/app bootstrap/cache
if [ ! -f .env ] || [ ! -f storage/app/installed ]; then
  echo "!! Aplikasi belum diinstal. Buka https://koperasi.pemuka.my.id/install di browser"
  echo "!! untuk mengisi database & akun admin. Setelah itu deploy berikutnya berjalan otomatis."
  exit 0
fi
chmod 600 .env || true

# 3. Folder storage & cache harus bisa ditulis
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
chmod -R u+rwX storage bootstrap/cache

# 4. APP_KEY
if ! grep -qE '^APP_KEY=base64:' .env; then
  "$PHP" artisan key:generate --force
fi

# 5. Database, admin pertama, dan cache konfigurasi
"$PHP" artisan config:clear
"$PHP" artisan migrate --force
"$PHP" artisan koperasi:install
"$PHP" artisan optimize
echo "== Selesai. Buka https://koperasi.pemuka.my.id"
