#!/bin/sh
set -e

# Siapkan schema database produksi secara otomatis saat container starts.
# Env DB_* disuntikkan oleh Vercel; tanpa env yang benar proses ini akan
# berhenti setelah beberapa percobaan dan container tetap aktif supaya
# error bisa dibaca dari Runtime Logs.
migrate_ok=0

for attempt in 1 2 3 4 5 6 7 8 9 10; do
    if php artisan migrate --force --no-interaction; then
        migrate_ok=1
        break
    fi

    echo "Database belum siap (percobaan $attempt/10). Coba lagi dalam 3 detik..."
    sleep 3
done

if [ "$migrate_ok" -eq 1 ]; then
    # firstOrCreate pada seeder membuat ini aman dijalankan berulang kali.
    php artisan db:seed --force --no-interaction || echo "Seeder dilewati; cek Runtime Logs."
else
    echo "PERINGATAN: migrasi gagal. Periksa DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di Vercel."
fi

exec "$@"
