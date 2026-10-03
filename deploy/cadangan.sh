#!/usr/bin/env bash
# Cadangan database dan berkas unggahan, dikirim terenkripsi ke penyimpanan
# objek di penyedia lain. Jalan sendiri tiap pukul 01.00 lewat cron, dan
# dijalankan manual sehari sebelum hari ujian:
#
#   sudo -iu ujian bash /var/www/ujian/deploy/cadangan.sh
#
# Tujuannya remote rclone bernama "cadangan", jenis crypt, yang dibuat sekali
# lewat rclone config. Caranya ada di README. Kata sandi remote itu dan APP_KEY
# wajib disimpan di pengelola kata sandi, bukan di server ini. Tanpa keduanya
# cadangan tidak bisa dibuka, dan kata sandi kartu siswa tidak bisa dibaca.

set -euo pipefail

TUJUAN=${CADANGAN_TUJUAN:-cadangan:ujian}
SIMPAN_HARI=14
TANGGAL=$(date +%Y-%m-%d-%H%M)
SEMENTARA=$(mktemp -d)
trap 'rm -rf "$SEMENTARA"' EXIT

pg_dump -Fc -d ujian -f "$SEMENTARA/ujian-$TANGGAL.dump"
tar -czf "$SEMENTARA/berkas-$TANGGAL.tar.gz" -C /var/www/ujian/storage/app public

rclone copy "$SEMENTARA" "$TUJUAN/$TANGGAL"

# Cadangan yang lebih tua dari dua pekan dibuang.
rclone delete --min-age "${SIMPAN_HARI}d" "$TUJUAN"
rclone rmdirs --leave-root "$TUJUAN"

echo "$(date '+%F %T') cadangan $TANGGAL terkirim."
