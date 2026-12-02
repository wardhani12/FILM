<?php

namespace App\Imports;

use App\Models\Film;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class ImporFilm implements ToModel, WithHeadingRow, WithChunkReading
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        // Cari kolom judul (mendukung berbagai variasi penamaan kolom)
        $title = $row['title'] 
            ?? $row['judul'] 
            ?? $row['movie_title'] 
            ?? $row['film'] 
            ?? $row['name'] 
            ?? $row['nama_film'] 
            ?? null;

        if (empty($title) || trim($title) === '') {
            return null;
        }

        $title = trim($title);

        // Cari kolom genre
        $genres = $row['genres'] 
            ?? $row['genre'] 
            ?? $row['kategori'] 
            ?? $row['category'] 
            ?? 'N/A';

        // Normalisasi separator jika koma menjadi pipe
        if (is_string($genres) && str_contains($genres, ',') && !str_contains($genres, '|')) {
            $genres = implode('|', array_map('trim', explode(',', $genres)));
        }

        // Cari deskripsi
        $description = $row['description'] 
            ?? $row['deskripsi'] 
            ?? $row['overview'] 
            ?? $row['sinopsis'] 
            ?? null;

        // Cari durasi
        $duration = $row['duration'] 
            ?? $row['durasi'] 
            ?? $row['runtime'] 
            ?? null;

        $movieId = $row['movieid'] ?? $row['id'] ?? null;

        // Data yang akan disimpan
        $data = [
            'genres' => $genres ?: 'N/A',
        ];

        if (!empty($description)) {
            $data['description'] = $description;
        }
        if (!empty($duration)) {
            $data['duration'] = $duration;
        }

        // Gunakan updateOrCreate berdasarkan title (atau movieId jika ada) agar tidak terjadi duplikasi
        if ($movieId && is_numeric($movieId)) {
            return Film::updateOrCreate(
                ['movieId' => (int)$movieId],
                array_merge(['title' => $title], $data)
            );
        }

        return Film::updateOrCreate(
            ['title' => $title],
            $data
        );
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
