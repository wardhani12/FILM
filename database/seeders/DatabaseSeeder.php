<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Panggil Seeder Fokus Penelitian User 1 (232 Film & 232 Rating)
        $this->call([
            MovieLensFullSeeder::class,
        ]);
    }
}
