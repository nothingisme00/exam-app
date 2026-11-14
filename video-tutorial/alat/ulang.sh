#!/bin/sh
# Mengosongkan database lalu mengisi data contoh video, untuk sesi cloud yang
# menjalankan PHP 8.4 lewat image Docker ujian-php84. Di laptop Windows cukup
# php artisan migrate:fresh lalu php video-tutorial/alat/data-video.php.
set -e
cd "$(dirname "$0")/../.."
su postgres -c "dropdb --if-exists ujian && createdb -O ujian ujian"
docker run --rm --network host -v "$PWD":/app -w /app ujian-php84 php artisan migrate --force >/dev/null
docker run --rm --network host -v "$PWD":/app -w /app ujian-php84 php video-tutorial/alat/data-video.php "$@"
