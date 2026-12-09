#!/bin/sh
set -e

# Siapkan schema database produksi secara otomatis saat container start.
# Migrasi dijalankan di background supaya FrankenPHP bisa listen sebelum
# batas startup Vercel (±28 detik) habis. Perintah app:migrate-and-seed
# memakai advisory lock database, sehingga aman jika beberapa container
# start bersamaan.
# Migrasi memakai koneksi unpooled (advisory lock butuh koneksi sesi); request web
# memakai URL pooled (lihat config/database.php).
if [ -n "$DATABASE_URL_UNPOOLED" ] && [ -z "$DB_URL" ]; then
    DB_URL="$DATABASE_URL_UNPOOLED" php artisan app:migrate-and-seed &
else
    php artisan app:migrate-and-seed &
fi

migrate_pid=$!

# Tunggu sebentar agar boot normal (database sudah ter-migrate) tetap
# melayani request tanpa error. Jika migrasi masih lama, server tetap
# dijalankan dan migrasi lanjut di background.
waited=0
while kill -0 "$migrate_pid" 2>/dev/null; do
    if [ "$waited" -ge 15 ]; then
        echo "Migrasi masih berjalan di background; server tetap dijalankan."
        break
    fi

    sleep 1
    waited=$((waited + 1))
done

exec "$@"
