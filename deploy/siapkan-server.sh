#!/usr/bin/env bash
# Menyiapkan VPS Ubuntu 24.04 yang masih kosong. Dijalankan SEKALI sebagai root,
# sesudah folder deploy disalin dari laptop:
#
#   scp -r deploy root@ALAMAT_IP:/root/
#   ssh root@ALAMAT_IP
#   bash /root/deploy/siapkan-server.sh ujian.namadomain.id surel@namadomain.id
#
# Syarat sebelum menjalankan:
# 1. Domain sudah diarahkan ke alamat IP server ini, kalau tidak HTTPS gagal.
# 2. Kunci SSH laptop sudah bisa dipakai masuk sebagai root. Skrip ini
#    mematikan masuk lewat kata sandi, jadi tanpa kunci Anda terkunci di luar.
#
# Versi PHP dan PostgreSQL disamakan dengan laptop pengembangan, yaitu PHP 8.4
# dan PostgreSQL 18, supaya tidak ada kejutan yang hanya muncul di server.

set -euo pipefail

DOMAIN=${1:?Tulis domainnya, misalnya ujian.namadomain.id}
SUREL=${2:?Tulis surel untuk pemberitahuan HTTPS dari Let\'s Encrypt}
FOLDER_DEPLOY=$(cd "$(dirname "$0")" && pwd)
APLIKASI=/var/www/ujian

if [ ! -s /root/.ssh/authorized_keys ]; then
    echo "Belum ada kunci SSH di /root/.ssh/authorized_keys."
    echo "Salin dulu kunci laptop dengan ssh-copy-id root@ALAMAT_IP, lalu jalankan lagi."
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive

echo "== Zona waktu WIB, supaya jadwal cadangan dan catatan server terbaca jam sekolah"
timedatectl set-timezone Asia/Jakarta

echo "== Paket dasar"
apt-get update
apt-get -y upgrade
apt-get install -y software-properties-common ca-certificates curl git unzip \
    nginx certbot python3-certbot-nginx ufw fail2ban unattended-upgrades rclone

echo "== PHP 8.4"
add-apt-repository -y ppa:ondrej/php
apt-get update
apt-get install -y php8.4-fpm php8.4-cli php8.4-pgsql php8.4-gd php8.4-mbstring \
    php8.4-xml php8.4-zip php8.4-intl php8.4-bcmath php8.4-curl

echo "== PostgreSQL 18 dari repo resmi PostgreSQL"
apt-get install -y postgresql-common
/usr/share/postgresql-common/pgdg/apt.postgresql.org.sh -y
apt-get install -y postgresql-18

echo "== Node untuk membangun tampilan"
curl -fsSL https://deb.nodesource.com/setup_24.x | bash -
apt-get install -y nodejs

echo "== Composer, tanda tangannya diperiksa dulu"
SIDIK=$(curl -fsSL https://composer.github.io/installer.sig)
curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
echo "$SIDIK  /tmp/composer-setup.php" | sha384sum -c -
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm /tmp/composer-setup.php

echo "== Dua pengguna Linux"
# pengelola: untuk Anda masuk lewat SSH dan menjalankan sudo.
# ujian: pemilik kode dan proses PHP, tanpa sudo. Kalau aplikasi dibobol,
# penyerangnya terkurung di pengguna ini.
if ! id pengelola >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" pengelola
    usermod -aG sudo pengelola
    echo "Buat kata sandi pengelola. Dipakai untuk sudo, bukan untuk masuk SSH."
    passwd pengelola
fi
install -d -m 700 -o pengelola -g pengelola /home/pengelola/.ssh
install -m 600 -o pengelola -g pengelola /root/.ssh/authorized_keys /home/pengelola/.ssh/authorized_keys

if ! id ujian >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" ujian
fi
install -d -o ujian -g ujian -m 755 "$APLIKASI"

# Satu satunya perintah root yang boleh dijalankan pengguna ujian, dipakai
# pasang.sh karena OPcache tidak membaca ulang berkas PHP tanpa ini.
echo "ujian ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.4-fpm" > /etc/sudoers.d/ujian
chmod 440 /etc/sudoers.d/ujian

echo "== SSH hanya lewat kunci, root tidak boleh masuk"
# Berkas 00 dibaca lebih dulu dari 50-cloud-init.conf milik penyedia VPS,
# dan di sshd nilai yang terbaca pertama yang berlaku.
cat > /etc/ssh/sshd_config.d/00-ujian.conf <<'SSH'
PasswordAuthentication no
KbdInteractiveAuthentication no
PermitRootLogin no
SSH
systemctl reload ssh

echo "== Firewall: hanya SSH, HTTP, dan HTTPS"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

echo "== Pembaruan keamanan otomatis, dijadwalkan dini hari"
# Bawaan Ubuntu menjalankannya sekitar pukul 06.00 sampai 07.00, terlalu
# dekat dengan jam ujian. Server tidak pernah dinyalakan ulang otomatis.
dpkg-reconfigure -f noninteractive unattended-upgrades
install -d /etc/systemd/system/apt-daily-upgrade.timer.d
cat > /etc/systemd/system/apt-daily-upgrade.timer.d/jam.conf <<'JAM'
[Timer]
OnCalendar=
OnCalendar=*-*-* 02:00
RandomizedDelaySec=30m
JAM
systemctl daemon-reload

echo "== PostgreSQL hanya untuk server ini, dengan peran yang bukan superuser"
sed -i "s/^#\?listen_addresses.*/listen_addresses = 'localhost'/" /etc/postgresql/18/main/postgresql.conf
systemctl restart postgresql
if ! sudo -u postgres psql -tAc "SELECT 1 FROM pg_roles WHERE rolname = 'ujian'" | grep -q 1; then
    SANDI_DB=$(openssl rand -hex 24)
    sudo -u postgres psql -c "CREATE ROLE ujian LOGIN PASSWORD '$SANDI_DB'"
    sudo -u postgres createdb -O ujian ujian
    install -m 600 -o ujian -g ujian /dev/null /home/ujian/sandi-database.txt
    echo "$SANDI_DB" > /home/ujian/sandi-database.txt
fi

echo "== PHP-FPM: satu kolam milik pengguna ujian"
rm -f /etc/php/8.4/fpm/pool.d/www.conf
cat > /etc/php/8.4/fpm/pool.d/ujian.conf <<'KOLAM'
[ujian]
user = ujian
group = ujian
listen = /run/php/ujian.sock
listen.owner = www-data
listen.group = www-data

; Tiga puluh proses dengan jawaban sekitar 30 milidetik sanggup melayani
; ratusan kiriman per detik, dan tetap muat di RAM 4 GB. Jadi memperbesar
; VPS saat pekan ujian tidak perlu mengubah angka ini.
pm = dynamic
pm.max_children = 30
pm.start_servers = 4
pm.min_spare_servers = 2
pm.max_spare_servers = 8
pm.max_requests = 500

php_admin_value[memory_limit] = 256M
KOLAM

# OPcache tidak memeriksa ulang berkas, jadi pasang.sh wajib memuat ulang
# PHP-FPM sesudah kode baru masuk. Batas unggah 10 MB sejak 12 Oktober 2026,
# karena guru boleh menempel gambar langsung di template Excel. Gambar dari
# halaman tulis soal tetap dikecilkan di browser guru. Satu kiriman 20 MB,
# sama dengan client_max_body_size di nginx.conf.
cat > /etc/php/8.4/fpm/conf.d/99-ujian.ini <<'INI'
expose_php = Off
upload_max_filesize = 10M
post_max_size = 20M
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
realpath_cache_size = 4096K
realpath_cache_ttl = 600
INI
systemctl restart php8.4-fpm

echo "== Nginx"
sed "s/NAMA_DOMAIN/$DOMAIN/" "$FOLDER_DEPLOY/nginx.conf" > /etc/nginx/sites-available/ujian
ln -sf /etc/nginx/sites-available/ujian /etc/nginx/sites-enabled/ujian
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

echo "== Jadwal: tugas Laravel tiap menit, pemantau tiap 5 menit, cadangan tiap pukul 01.00"
# Pemantau sengaja baris sendiri, bukan lewat schedule:run, supaya penjadwal
# yang macet tetap ketahuan. Tanpa TELEGRAM_* di .env ia hanya diam.
cat > /etc/cron.d/ujian <<CRON
* * * * * ujian cd $APLIKASI && php artisan schedule:run >> /dev/null 2>&1
*/5 * * * * ujian cd $APLIKASI && php artisan ujian:pantau-server >> /dev/null 2>&1
0 1 * * * ujian bash $APLIKASI/deploy/cadangan.sh >> /home/ujian/cadangan.log 2>&1
CRON

echo "== Kunci baca saja untuk mengambil kode dari GitHub"
install -d -m 700 -o ujian -g ujian /home/ujian/.ssh
if [ ! -f /home/ujian/.ssh/id_ed25519 ]; then
    sudo -u ujian ssh-keygen -t ed25519 -N "" -f /home/ujian/.ssh/id_ed25519 -C "server-ujian"
fi

echo "== HTTPS lewat Let's Encrypt"
certbot --nginx --non-interactive --agree-tos --redirect -m "$SUREL" -d "$DOMAIN"
sed -i 's/listen 443 ssl;/listen 443 ssl http2;/; s/listen \[::\]:443 ssl ipv6only=on;/listen [::]:443 ssl http2 ipv6only=on;/' /etc/nginx/sites-available/ujian
nginx -t
systemctl reload nginx

cat <<SELESAI

Server siap. Mulai sekarang masuk sebagai pengelola, bukan root:
  ssh pengelola@$DOMAIN

Langkah berikutnya ada di PANDUAN.md bagian "Memasang di server":
1. Tempel kunci di bawah ini ke GitHub, Settings, Deploy keys, tanpa izin tulis:
$(cat /home/ujian/.ssh/id_ed25519.pub)
2. Kata sandi database ada di /home/ujian/sandi-database.txt.
SELESAI
