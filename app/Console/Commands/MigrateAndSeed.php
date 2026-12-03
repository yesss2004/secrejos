<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class MigrateAndSeed extends Command
{
    /**
     * Kunci advisory PostgreSQL untuk mencegah beberapa container
     * menjalankan migrasi secara bersamaan saat cold start.
     */
    private const POSTGRES_LOCK_KEY = 9272026;

    private const MYSQL_LOCK_NAME = 'secrejos_migrate';

    protected $signature = 'app:migrate-and-seed';

    protected $description = 'Jalankan migrasi dan seeder dengan penguncian database agar aman saat beberapa container start bersamaan';

    public function handle(): int
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $locked = false;

        try {
            if ($driver === 'pgsql') {
                $connection->select('SELECT pg_advisory_lock(?)', [self::POSTGRES_LOCK_KEY]);
                $locked = true;
            } elseif ($driver === 'mysql') {
                $result = $connection->selectOne('SELECT GET_LOCK(?, 60) AS acquired', [self::MYSQL_LOCK_NAME]);
                $locked = (int) ($result->acquired ?? 0) === 1;

                if (! $locked) {
                    $this->warn('Tidak bisa memperoleh lock migrasi; melanjutkan tanpa lock.');
                }
            }
        } catch (Throwable $exception) {
            $this->warn('Gagal memperoleh lock database: '.$exception->getMessage());
        }

        try {
            for ($attempt = 1; $attempt <= 10; $attempt++) {
                $exitCode = $this->call('migrate', [
                    '--force' => true,
                    '--no-interaction' => true,
                ]);

                if ($exitCode === self::SUCCESS) {
                    $this->call('db:seed', [
                        '--force' => true,
                        '--no-interaction' => true,
                    ]);

                    return self::SUCCESS;
                }

                $this->warn("Migrasi gagal (percobaan {$attempt}/10). Coba lagi dalam 3 detik...");
                sleep(3);
            }
        } finally {
            if ($locked) {
                if ($driver === 'pgsql') {
                    $connection->select('SELECT pg_advisory_unlock(?)', [self::POSTGRES_LOCK_KEY]);
                } elseif ($driver === 'mysql') {
                    $connection->select('SELECT RELEASE_LOCK(?)', [self::MYSQL_LOCK_NAME]);
                }
            }
        }

        $this->error('Migrasi gagal setelah 10 percobaan.');

        return self::FAILURE;
    }
}
