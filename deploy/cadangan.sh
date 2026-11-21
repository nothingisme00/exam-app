#!/usr/bin/env bash
# Cadangan database dan berkas unggahan, dikirim terenkripsi ke penyimpanan
# objek di penyedia lain. Jalan sendiri tiap pukul 01.00 lewat cron, dan
# dijalankan manual sehari sebelum hari ujian:
#
#   sudo -iu ujian bash /var/www/ujian/deploy/cadangan.sh
#
# Tujuannya remote rclone bernama "cadangan", jenis crypt, yang dibuat sekali
# lewat rclone config. Caranya ada di PANDUAN.md. Kata sandi remote itu dan APP_KEY
# wajib disimpan di pengelola kata sandi, bukan di server ini. Tanpa keduanya
# cadangan tidak bisa dibuka, dan kata sandi kartu siswa tidak bisa dibaca.

set -euo pipefail

TUJUAN=${CADANGAN_TUJUAN:-cadangan:ujian}
SIMPAN_HARI=14
TANGGAL=$(date +%Y-%m-%d-%H%M)
SEMENTARA=$(mktemp -d)
trap 'rm -rf "$SEMENTARA"' EXIT

# Database didump utuh tiap malam, karena isinya berubah terus.
pg_dump -Fc -d ujian -f "$SEMENTARA/ujian-$TANGGAL.dump"
rclone copy "$SEMENTARA" "$TUJUAN/dump/$TANGGAL"

# Berkas unggahan dikirim apa adanya, tidak dimampatkan ulang tiap malam.
# Nama berkas gambar adalah sidik isinya sejak 4 Oktober 2026, jadi berkasnya
# tidak pernah berubah dan yang terkirim hanya yang baru.
#
# Dulu seluruh folder di-tar ke mktemp dulu, jadi malam cadangan butuh ruang
# kosong sebesar seluruh unggahan di disk yang sama, dan tiap malam mengirim
# ulang semuanya lalu menyimpan empat belas salinannya.
#
# copy, bukan sync, dan itu disengaja. sync menghapus di tujuan apa yang sudah
# tidak ada di sumber, jadi satu kecelakaan di server ikut menghapus
# cadangannya. Gambar yang sudah disapu pembersih mingguan memang menetap di
# cadangan, dan itu harga yang murah.
rclone copy /var/www/ujian/storage/app/public "$TUJUAN/berkas"
# Tanda tangan kepala sekolah di cakram privat, bukan public, lihat
# app/Support/TandaTangan.php.
rclone copy /var/www/ujian/storage/app/private/ttd "$TUJUAN/ttd"

# Dump yang lebih tua dari dua pekan dibuang. Dibatasi ke awalan dump saja.
# Kalau menyasar seluruh tujuan, gambar yang masih dipakai ikut terhapus,
# karena umur berkasnya memang tua.
rclone delete --min-age "${SIMPAN_HARI}d" "$TUJUAN/dump"
rclone rmdirs --leave-root "$TUJUAN/dump"

# Penanda berhasil untuk ujian:pantau-server. Sampai di baris ini hanya kalau
# semua langkah di atas berhasil, karena set -e.
date +%s > /var/www/ujian/storage/app/cadangan-terakhir

echo "$(date '+%F %T') cadangan $TANGGAL terkirim."
