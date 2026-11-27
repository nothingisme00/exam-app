#!/usr/bin/env bash
# Memasang kode terbaru dari GitHub. Dijalankan sebagai pengguna ujian:
#
#   sudo -iu ujian
#   cd /var/www/ujian && bash deploy/pasang.sh
#
# Menolak jalan selama ada ujian yang sedang berlangsung. Kode baru di
# tengah ujian mengganti berkas tampilan yang sedang dipegang HP siswa. Untuk
# perbaikan darurat yang memang harus masuk saat itu juga, tambahkan --paksa.

set -euo pipefail
cd /var/www/ujian

tolak() {
    echo "$1"
    exit 1
}

# Dengan APP_ENV=local, Inertia merekam isi setiap halaman ke disk dan
# membukanya untuk siapapun lewat /_inertia/devtools. Dengan APP_DEBUG=true,
# setiap galat menampilkan isi .env ke layar.
grep -qx 'APP_ENV=production' .env || tolak "APP_ENV di .env harus production. Perbaiki dulu .env."
grep -qx 'APP_DEBUG=false' .env || tolak "APP_DEBUG di .env harus false. Perbaiki dulu .env."
grep -qx 'SESSION_SECURE_COOKIE=true' .env || tolak "SESSION_SECURE_COOKIE di .env harus true. Perbaiki dulu .env."
# Sakelar masa uji coba pembayaran. Menyala di server berarti langganan yang
# habis tidak pernah mengunci siapapun.
! grep -qx 'LANGGANAN_TANPA_BATAS=true' .env || tolak "LANGGANAN_TANPA_BATAS di .env harus dihapus atau false. Perbaiki dulu .env."
# Dengan sesi berkas, menyalakan kode dari HP superadmin tidak lagi
# mengeluarkan perangkat lain. Dengan cache berkas, hitungan pembatas masuk
# tidak atomik, karena FileStore::increment membaca lalu menulis.
grep -qx 'SESSION_DRIVER=database' .env || tolak "SESSION_DRIVER di .env harus database. Perbaiki dulu .env."
grep -qx 'CACHE_STORE=database' .env || tolak "CACHE_STORE di .env harus database. Perbaiki dulu .env."

# Pada pemasangan pertama tabelnya belum ada.
if [ "${1:-}" != "--paksa" ] && [ "$(psql -d ujian -tAc "SELECT to_regclass('sesi_ujian') IS NOT NULL")" = "t" ]; then
    BERJALAN=$(psql -d ujian -tAc "SELECT count(*) FROM sesi_ujian WHERE status = 'berjalan'")
    [ "$BERJALAN" = "0" ] || tolak "Ada $BERJALAN ruang ujian yang sedang berjalan. Pasang sesudah semua sesi ditutup."
fi

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force

# Di Linux perintah ini berhasil sungguhan, tidak seperti di Windows.
[ -L public/storage ] || php artisan storage:link

php artisan optimize
sudo /usr/bin/systemctl reload php8.4-fpm

echo "Terpasang: $(git log -1 --format='%h %s')"
