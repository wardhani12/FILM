<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CineMatchController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\OtentikasiController;
use App\Http\Controllers\FilmController;
use App\Http\Controllers\RekomendasiController;

// -------------------------------------------------------------
// Halaman Publik (Landing Page Website Film & Katalog Umum)
// -------------------------------------------------------------
Route::get('/', [CineMatchController::class, 'home'])->name('cinematch.home');
Route::get('/movies', [CineMatchController::class, 'movies'])->name('cinematch.movies');
Route::get('/movie/{id}', [CineMatchController::class, 'show'])->name('cinematch.show');
Route::get('/search', [CineMatchController::class, 'movies'])->name('search');

// -------------------------------------------------------------
// Halaman Otentikasi (Publik)
// -------------------------------------------------------------
Route::get('/login', [HalamanController::class, 'login'])->name('login');
Route::post('/login', [OtentikasiController::class, 'login']);
Route::get('/register', [HalamanController::class, 'register'])->name('register');
Route::post('/register', [OtentikasiController::class, 'register']);
Route::match(['get', 'post'], '/logout', [OtentikasiController::class, 'logout'])->name('logout');

// -------------------------------------------------------------
// Fitur Rekomendasi CBF + Naive Bayes & Akun (Wajib Login)
// -------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/home', [CineMatchController::class, 'home'])->name('home');
    Route::get('/rekomendasi-anda', [CineMatchController::class, 'rekomendasi'])->name('cinematch.rekomendasi');
    Route::get('/watchlist', [CineMatchController::class, 'watchlist'])->name('cinematch.watchlist');
    Route::post('/watchlist/toggle/{movieId}', [CineMatchController::class, 'toggleWatchlist'])->name('cinematch.watchlist.toggle');
    Route::post('/rating/simpan', [CineMatchController::class, 'rateMovie'])->name('cinematch.rate');
    Route::get('/research-performance', [CineMatchController::class, 'research'])->name('cinematch.research');
    Route::get('/admin/dashboard', [CineMatchController::class, 'admin'])->name('cinematch.admin');
    Route::get('/switch-user/{id}', [CineMatchController::class, 'switchUser'])->name('cinematch.switch-user');
    Route::get('/watch/{id}', [HalamanController::class, 'watch'])->name('watch');

    // Modul Sistem Rekomendasi & Evaluasi Paper
    Route::prefix('rekomendasi')->name('rekomendasi.')->group(function () {
        Route::get('/', [RekomendasiController::class, 'index'])->name('index');
        Route::get('/preferensi', [RekomendasiController::class, 'preferensi'])->name('preferensi');
        Route::post('/preferensi/simpan', [RekomendasiController::class, 'simpanRating'])->name('simpan');
        Route::delete('/preferensi/{movieId}', [RekomendasiController::class, 'hapusRating'])->name('hapus');
        Route::get('/ganti-user/{id}', [RekomendasiController::class, 'gantiUser'])->name('ganti-user');
        Route::get('/evaluasi', [RekomendasiController::class, 'evaluasi'])->name('evaluasi');
        Route::get('/quick-calc/{movieId}', [RekomendasiController::class, 'quickCalc'])->name('quick-calc');
    });

    Route::get('/preferensi', [RekomendasiController::class, 'preferensi'])->name('preferensi.direct');

    // Modul Administrator Film
    Route::get('/admin', [CineMatchController::class, 'admin'])->name('admin');
    Route::post('/admin/movies', [FilmController::class, 'store'])->name('movies.store');
    Route::post('/admin/movies/{id}', [FilmController::class, 'update'])->name('movies.update');
    Route::delete('/admin/movies/{id}', [FilmController::class, 'destroy'])->name('movies.destroy');
    Route::post('/admin/movies/import', [FilmController::class, 'importExcel'])->name('movies.import');
    Route::post('/admin/movies/{id}/auto-poster', [FilmController::class, 'autoFetchPoster'])->name('movies.auto-poster');
    Route::post('/admin/movies/auto-poster-batch', [FilmController::class, 'autoFetchPosterBatch'])->name('movies.auto-poster-batch');
});

// -------------------------------------------------------------
// Fallback Asset Storage (Mengatasi Symlink & ACL Windows/XAMPP)
// -------------------------------------------------------------
Route::get('/storage/{path}', function ($path) {
    $baseDir = realpath(storage_path('app/public'));
    $filePath = realpath(storage_path('app/public/' . $path));
    if (!$baseDir || !$filePath || !str_starts_with($filePath, $baseDir) || !is_file($filePath)) {
        abort(404);
    }

    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeMap = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
    ];
    $mime = $mimeMap[$ext] ?? (function_exists('mime_content_type') ? (@mime_content_type($filePath) ?: 'application/octet-stream') : 'application/octet-stream');

    $stream = @fopen($filePath, 'rb');
    if ($stream === false) {
        abort(404);
    }

    return response()->stream(function () use ($stream) {
        fpassthru($stream);
        fclose($stream);
    }, 200, [
        'Content-Type'   => $mime,
        'Content-Length' => filesize($filePath),
        'Cache-Control'  => 'public, max-age=86400',
    ]);
})->where('path', '.*')->name('storage.public');

