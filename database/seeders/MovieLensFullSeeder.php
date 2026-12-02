<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MovieLensFullSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Mengimpor dataset penelitian fokus User 1 (232 film dan 232 rating)
     * sesuai naskah publikasi ilmiah (RABIT Vol. 11 No. 1, Jan 2026).
     */
    public function run(): void
    {
        $this->command?->info('=== Mulai Import Dataset Penelitian User 1 (232 Film, 232 Rating) ===');

        // -------------------------------------------------------------
        // 1. Seed Akun User 1 (Subjek Penelitian) & Admin
        // -------------------------------------------------------------
        $this->command?->info('1. Membuat akun User 1 (Subjek Penelitian) & Admin...');
        $users = [];
        $now = now();
        $defaultPassword = sha1('password123');

        // Akun Subjek Penelitian (User 1)
        $users[] = [
            'id' => 1,
            'name' => 'User 1',
            'email' => 'user1@example.com',
            'password' => $defaultPassword,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        // Akun Admin & Test bawaan
        $users[] = [
            'id' => 999,
            'name' => 'Admin MOVIX',
            'email' => 'admin@example.com',
            'password' => $defaultPassword,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $users[] = [
            'id' => 1000,
            'name' => 'User Test',
            'email' => 'user@example.com',
            'password' => $defaultPassword,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        DB::table('users')->insertOrIgnore($users);
        $this->command?->info('✓ Berhasil menyiapkan akun User 1 & Admin (password: password123).');

        // -------------------------------------------------------------
        // 2. Import 232 Film dari movielens_movies.csv
        // -------------------------------------------------------------
        $moviesPath = database_path('data/movielens_movies.csv');
        if (!file_exists($moviesPath)) {
            $this->command?->error('File CSV film tidak ditemukan di: ' . $moviesPath);
            return;
        }

        $this->command?->info('2. Mengimpor katalog 232 film...');
        $movieCount = 0;
        $batch = [];
        $batchSize = 500;

        if (($handle = fopen($moviesPath, 'r')) !== false) {
            $header = fgetcsv($handle); // skip header
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 3) continue;

                $movieId = (int)$row[0];
                $title   = $row[1];
                $genres  = $row[2];
                $poster  = !empty($row[3]) ? $row[3] : null;

                $batch[] = [
                    'movieId'         => $movieId,
                    'title'           => $title,
                    'genres'          => $genres,
                    'description'     => 'Katalog film MovieLens: ' . $title,
                    'duration'        => '120m',
                    'poster_filename' => $poster,
                    'video_filename'  => null,
                ];

                $movieCount++;

                if (count($batch) >= $batchSize) {
                    DB::table('movies')->insertOrIgnore($batch);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                DB::table('movies')->insertOrIgnore($batch);
                $batch = [];
            }
            fclose($handle);
        }
        $this->command?->info("✓ Berhasil mengimpor $movieCount entitas film ke tabel 'movies'.");

        // -------------------------------------------------------------
        // 3. Import 232 Rating Transaksi User 1 dari movielens_ratings.csv
        // -------------------------------------------------------------
        $ratingsPath = database_path('data/movielens_ratings.csv');
        if (!file_exists($ratingsPath)) {
            $this->command?->error('File CSV rating tidak ditemukan di: ' . $ratingsPath);
            return;
        }

        $this->command?->info('3. Mengimpor 232 transaksi rating User 1...');
        $ratingCount = 0;
        $rBatch = [];
        $rBatchSize = 500;

        if (($handle = fopen($ratingsPath, 'r')) !== false) {
            $header = fgetcsv($handle); // skip header
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 4) continue;

                $userId    = (int)$row[0];
                if ($userId !== 1) continue;
                $movieId   = (int)$row[1];
                $rating    = (float)$row[2];
                $timestamp = !empty($row[3]) ? (int)$row[3] : time();

                $rBatch[] = [
                    'userId'    => $userId,
                    'movieId'   => $movieId,
                    'rating'    => $rating,
                    'timestamp' => $timestamp,
                ];

                $ratingCount++;

                if (count($rBatch) >= $rBatchSize) {
                    DB::table('ratings')->insertOrIgnore($rBatch);
                    $rBatch = [];
                }
            }

            if (!empty($rBatch)) {
                DB::table('ratings')->insertOrIgnore($rBatch);
                $rBatch = [];
            }
            fclose($handle);
        }
        $this->command?->info("✓ Berhasil mengimpor $ratingCount data riwayat rating ke tabel 'ratings'.");
        $this->command?->info('=== Seluruh Dataset MovieLens Berhasil Diimpor Sempurna ===');
    }
}
