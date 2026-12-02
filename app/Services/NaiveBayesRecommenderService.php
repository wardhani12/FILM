<?php

namespace App\Services;

use App\Models\Film;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * NaiveBayesRecommenderService
 *
 * Implementasi Content-Based Filtering menggunakan Bernoulli Naive Bayes
 * berdasarkan 17 Fitur Genre MovieLens sesuai Naskah Publikasi Ilmiah:
 * "Sistem Rekomendasi Film Berbasis Content-Based Filtering Menggunakan Naive Bayes"
 *
 * Metodologi:
 * 1. 17 Dimensi Vektor Genre Biner (Multi-Hot Encoding)
 * 2. Normalisasi Rating Personalisasi Mean-Centering: r_norm(u,i) = r(u,i) - r_bar(u)
 * 3. Pelabelan Biner: C1 (Relevan/Disukai, r_norm > 0) & C0 (Tidak Relevan, r_norm <= 0)
 * 4. Prior Probability: P(Ck) = N(Ck) / N_total
 * 5. Likelihood dengan Laplace Smoothing (alpha = 1): P(xj=1 | Ck) = (N(xj=1, Ck) + 1) / (N(Ck) + 2)
 * 6. Posterior Probability dengan Log-Sum-Exp & Normalisasi Interval [0, 1]
 * 7. Estimasi Rating (Persamaan 6): r_hat(A) = mu_0 + P(Relevan | A) * (mu_1 - mu_0)
 * 8. Pemeringkatan Top-N Kandidat Film Belum Ditonton
 */
class NaiveBayesRecommenderService
{
    /**
     * 17 Genre Standar Dataset Penelitian
     */
    public const GENRES = [
        'Action',
        'Adventure',
        'Animation',
        'Children',
        'Comedy',
        'Crime',
        'Drama',
        'Fantasy',
        'Film-Noir',
        'Horror',
        'Musical',
        'Mystery',
        'Romance',
        'Sci-Fi',
        'Thriller',
        'War',
        'Western',
    ];

    /**
     * Data Tolak Ukur Ilmiah (Offline Benchmark Penelitian RABIT Journal Vol. 11 No. 1, Jan 2026)
     * Tabel 4: Hasil evaluasi rata-rata ± simpangan baku antarfold (n = 100, definisi relevan r >= 5)
     */
    public const RESEARCH_BENCHMARK = [
        'dataset' => [
            'name'           => 'MovieLens Small (User ID 1)',
            'user_profile'   => 'User ID 1 (Benchmark Paper)',
            'total_ratings'  => 232,
            'unique_movies'  => 232,
            'genres_count'   => 17,
            'mean_rating'    => 4.3664,
            'c1_relevant'    => 124,
            'c0_irrelevant'  => 108,
            'eval_folds'     => 10,
            'eval_repeats'   => 10,
            'total_runs'     => 100,
        ],
        'metrics' => [
            [
                'metric'      => 'Precision at 5 (Precision@5)',
                'acronym'     => 'Precision@5',
                'model_score' => '0,702 ± 0,197',
                'value'       => 0.702,
                'std'         => 0.197,
                'baseline'    => 0.535,
                'baseline_str'=> '0,535 ± 0,095',
                'diff'        => '+0,167 (+31,2%)',
                'status'      => 'Unggul Signifikan (p < 0,001)',
                'desc'        => 'Rata-rata 70,2% dari 5 film teratas terbukti relevan (rating 5), unggul signifikan terhadap baseline acak (0,535).',
            ],
            [
                'metric'      => 'Recall at 5 (Recall@5)',
                'acronym'     => 'Recall@5',
                'model_score' => '0,285 ± 0,075',
                'value'       => 0.285,
                'std'         => 0.075,
                'baseline'    => 0.216,
                'baseline_str'=> '0,216 ± 0,006',
                'diff'        => '+0,069 (+31,9%)',
                'status'      => 'Unggul Konsisten',
                'desc'        => 'Proporsi film relevan yang masuk Top-5 (dibatasi secara struktural 5/12 ≈ 0,42 karena ~12 film relevan per fold).',
            ],
            [
                'metric'      => 'Recall at 10 (Recall@10)',
                'acronym'     => 'Recall@10',
                'model_score' => '0,500 ± 0,089',
                'value'       => 0.500,
                'std'         => 0.089,
                'baseline'    => 0.431,
                'baseline_str'=> '0,431 ± 0,010',
                'diff'        => '+0,069 (+16,0%)',
                'status'      => 'Unggul Konsisten',
                'desc'        => 'Separuh (50,0%) film relevan pada fold uji berhasil masuk dalam 10 besar rekomendasi teratas.',
            ],
            [
                'metric'      => 'F1-Score at 5 (F1@5)',
                'acronym'     => 'F1@5',
                'model_score' => '0,403 ± 0,103',
                'value'       => 0.403,
                'std'         => 0.103,
                'baseline'    => 0.305,
                'baseline_str'=> '0,305 ± 0,019',
                'diff'        => '+0,098 (+32,1%)',
                'status'      => 'Unggul Konsisten',
                'desc'        => 'Rata-rata harmonik Precision@5 dan Recall@5 yang jauh melampaui ranking acak (0,305).',
            ],
            [
                'metric'      => 'Normalized Discounted Cumulative Gain (NDCG@5)',
                'acronym'     => 'NDCG@5',
                'model_score' => '0,713 ± 0,208',
                'value'       => 0.713,
                'std'         => 0.208,
                'baseline'    => 0.535,
                'baseline_str'=> '0,535 ± 0,095',
                'diff'        => '+0,178 (+33,3%)',
                'status'      => 'Unggul Signifikan (p < 0,001)',
                'desc'        => 'Mengukur kualitas pemeringkatan di posisi puncak dengan diskonto logaritmik (unggul +0,178 dari baseline).',
            ],
            [
                'metric'      => 'Mean Average Precision (MAP)',
                'acronym'     => 'MAP',
                'model_score' => '0,686 ± 0,123',
                'value'       => 0.686,
                'std'         => 0.123,
                'baseline'    => 0.592,
                'baseline_str'=> '0,592 ± 0,083',
                'diff'        => '+0,094 (+15,9%)',
                'status'      => 'Unggul Signifikan (p < 0,001)',
                'desc'        => 'Menilai kualitas peringkat keseluruhan di seluruh posisi film relevan pada setiap fold uji.',
            ],
            [
                'metric'      => 'Mean Absolute Error (MAE)',
                'acronym'     => 'MAE',
                'model_score' => '0,626 ± 0,099',
                'value'       => 0.626,
                'std'         => 0.099,
                'baseline'    => 0.680,
                'baseline_str'=> '0,680 ± 0,096',
                'diff'        => '-7,9% (Galat Lebih Rendah)',
                'status'      => 'Lebih Akurat',
                'desc'        => 'Galat estimasi rating turun dari 0,680 menjadi 0,626 (selisih ~0,63 poin pada skala 1,0–5,0) menggunakan Persamaan (6).',
            ],
        ],
    ];

    /**
     * Membangun Profil Preferensi Pengguna (Training Model Naive Bayes)
     * Catatan: Rata-rata rating dihitung murni dari histori pengguna terkait,
     * BUKAN hardcoded 4.3664 untuk semua pengguna.
     */
    public function buildUserProfile(int $userId): array
    {
        $startTime = microtime(true);

        // Ambil transaksi rating pengguna beserta informasi genre film
        $ratings = DB::table('ratings')
            ->join('movies', 'ratings.movieId', '=', 'movies.movieId')
            ->where('ratings.userId', $userId)
            ->select('ratings.movieId', 'ratings.rating', 'movies.title', 'movies.genres')
            ->get();

        $totalRatings = $ratings->count();

        // Fallback jika pengguna baru belum memiliki transaksi rating
        if ($totalRatings === 0) {
            return [
                'has_ratings'   => false,
                'userId'        => $userId,
                'total_ratings' => 0,
                'mean_rating'   => 3.5000,
                'mu_1'          => 4.5000,
                'mu_0'          => 2.5000,
                'c1_count'      => 0,
                'c0_count'      => 0,
                'prior_c1'      => 0.5000,
                'prior_c0'      => 0.5000,
                'genre_stats'   => [],
                'train_time'    => 0,
            ];
        }

        // 1. Hitung Rata-rata Rating Personal (Ambang Batas Subjektif r_bar, Persamaan 2)
        $meanRatingRaw = (float)$ratings->avg('rating');
        $meanRating = round($meanRatingRaw, 4);

        // 2. Pembentukan Label Kelas Relevan (C1: r_norm > 0 / r > r_bar) & Tidak Relevan (C0: r_norm <= 0)
        $c1Ratings = $ratings->filter(fn($r) => (float)$r->rating > $meanRatingRaw);
        $c0Ratings = $ratings->filter(fn($r) => (float)$r->rating <= $meanRatingRaw);

        $c1Count = $c1Ratings->count();
        $c0Count = $c0Ratings->count();

        // Rata-rata rating aktual per kelas (mu_1 untuk Relevan & mu_0 untuk Tidak Relevan, Persamaan 6)
        $mu1 = $c1Count > 0 ? round((float)$c1Ratings->avg('rating'), 4) : $meanRating;
        $mu0 = $c0Count > 0 ? round((float)$c0Ratings->avg('rating'), 4) : $meanRating;

        // 3. Perhitungan Prior Probability: P(Ck) = N(Ck) / N_total
        $priorC1 = round($c1Count / $totalRatings, 4);
        $priorC0 = round($c0Count / $totalRatings, 4);

        // 4. Perhitungan Likelihood dengan Pemulusan Laplace:
        // P(xj=1 | Ck) = (N(xj=1, Ck) + 1) / (N(Ck) + 2)
        // P(xj=0 | Ck) = 1 - P(xj=1 | Ck)
        $genreStats = [];

        foreach (self::GENRES as $genre) {
            $nC1 = $c1Ratings->filter(fn($r) => $this->hasGenre($r->genres, $genre))->count();
            $nC0 = $c0Ratings->filter(fn($r) => $this->hasGenre($r->genres, $genre))->count();

            $pPresentC1 = ($nC1 + 1) / ($c1Count + 2);
            $pPresentC0 = ($nC0 + 1) / ($c0Count + 2);

            $ratio = $pPresentC0 > 0 ? round($pPresentC1 / $pPresentC0, 3) : 1.0;
            $tendency = ($pPresentC1 > $pPresentC0 * 1.05) ? 'Afinitas Positif' : (($pPresentC1 < $pPresentC0 * 0.95) ? 'Afinitas Negatif' : 'Netral');

            $genreStats[$genre] = [
                'genre'        => $genre,
                'n_c1'         => $nC1,
                'n_c0'         => $nC0,
                'count_c1'     => $nC1,
                'count_c0'     => $nC0,
                'p_present_c1' => round($pPresentC1, 6),
                'p_present_c0' => round($pPresentC0, 6),
                'p_absent_c1'  => round(1.0 - $pPresentC1, 6),
                'p_absent_c0'  => round(1.0 - $pPresentC0, 6),
                'ratio'        => $ratio,
                'importance'   => round($pPresentC1 / max($pPresentC0, 1e-6), 2),
                'tendency'     => $tendency,
            ];
        }

        // Urutkan genre berdasarkan rasio afinitas kesukaan tertinggi
        $genreRatios = [];
        foreach ($genreStats as $g => $s) {
            if ($s['count_c1'] > 0) {
                $genreRatios[$g] = $s['ratio'];
            }
        }
        arsort($genreRatios);
        $topGenres = array_keys($genreRatios);

        $elapsed = round(microtime(true) - $startTime, 4);

        return [
            'has_ratings'   => true,
            'userId'        => $userId,
            'total_ratings' => $totalRatings,
            'mean_rating'   => $meanRating,
            'mu_1'          => $mu1,
            'mu_0'          => $mu0,
            'c1_count'      => $c1Count,
            'c0_count'      => $c0Count,
            'prior_c1'      => $priorC1,
            'prior_c0'      => $priorC0,
            'genre_stats'   => $genreStats,
            'top_genres'    => $topGenres,
            'train_time'    => $elapsed,
        ];
    }

    /**
     * Hitung Skor Probabilitas Posterior Naive Bayes untuk Sebuah Film
     */
    public function scoreMovie(array $profile, object $movie): array
    {
        $movieId = $movie->movieId ?? $movie->id;
        $title = $movie->title ?? 'Untitled';
        $genresStr = $movie->genres ?? '';

        if (!$profile['has_ratings']) {
            $matchedGenres = array_values(array_filter(explode('|', $genresStr)));
            return [
                'movieId'          => $movieId,
                'title'            => $title,
                'genres'           => $genresStr,
                'posterior_c1'     => 0.5000,
                'posterior_c0'     => 0.5000,
                'predicted_rating' => 3.5,
                'match_percentage' => 50.0,
                'is_relevant'      => false,
                'log_c1'           => 0.0,
                'log_c0'           => 0.0,
                'genre_breakdown'  => [],
                'matched_genres'   => $matchedGenres,
                'explanation'      => 'Belum ada data rating untuk menghitung personalisasi.',
            ];
        }

        // Inisialisasi akumulasi Log Probability dengan Prior
        $logC1 = log(max($profile['prior_c1'], 1e-9));
        $logC0 = log(max($profile['prior_c0'], 1e-9));

        $genreBreakdown = [];
        $matchedGenres = [];

        foreach (self::GENRES as $g) {
            $isPresent = $this->hasGenre($genresStr, $g);
            $stat = $profile['genre_stats'][$g] ?? null;

            if ($stat) {
                if ($isPresent) {
                    $p1 = $stat['p_present_c1'];
                    $p0 = $stat['p_present_c0'];
                    $matchedGenres[] = $g;
                } else {
                    $p1 = $stat['p_absent_c1'];
                    $p0 = $stat['p_absent_c0'];
                }

                $logC1 += log(max($p1, 1e-12));
                $logC0 += log(max($p0, 1e-12));

                $genreBreakdown[$g] = [
                    'genre'      => $g,
                    'is_present' => $isPresent,
                    'p_c1'       => $p1,
                    'p_c0'       => $p0,
                    'ratio'      => $p0 > 0 ? round($p1 / $p0, 2) : 1.0,
                ];
            }
        }

        // Normalisasi Posterior menggunakan Logistic Function untuk stabilitas numerik:
        // P(C1|x) = 1 / (1 + exp(logC0 - logC1))
        $diff = $logC0 - $logC1;
        if ($diff > 50) {
            $posteriorC1 = 0.0;
        } elseif ($diff < -50) {
            $posteriorC1 = 1.0;
        } else {
            $posteriorC1 = 1.0 / (1.0 + exp($diff));
        }
        $posteriorC0 = 1.0 - $posteriorC1;

        // Estimasi Prediksi Rating Berbasis Model (Persamaan 6 Paper RABIT 2026):
        // r_hat(A) = mu_0 + P(Relevan | A) * (mu_1 - mu_0)
        $mu1 = $profile['mu_1'] ?? 5.0;
        $mu0 = $profile['mu_0'] ?? $profile['mean_rating'];
        $predictedRating = $mu0 + ($posteriorC1 * ($mu1 - $mu0));
        $predictedRating = max(1.0, min(5.0, round($predictedRating, 2)));

        $matchPercent = round($posteriorC1 * 100, 1);
        $isRelevant = $posteriorC1 >= 0.5;

        // Hasilkan narasi penjelasan personalisasi yang informatif
        $explanation = $this->buildExplanation($matchedGenres, $posteriorC1, $isRelevant);

        return [
            'movieId'          => $movieId,
            'title'            => $title,
            'genres'           => $genresStr,
            'posterior_c1'     => round($posteriorC1, 4),
            'posterior_c0'     => round($posteriorC0, 4),
            'predicted_rating' => $predictedRating,
            'match_percentage' => $matchPercent,
            'is_relevant'      => $isRelevant,
            'log_c1'           => round($logC1, 4),
            'log_c0'           => round($logC0, 4),
            'genre_breakdown'  => $genreBreakdown,
            'matched_genres'   => $matchedGenres,
            'explanation'      => $explanation,
        ];
    }

    /**
     * Membangun narasi personalisasi mengapa film direkomendasikan
     */
    private function buildExplanation(array $matchedGenres, float $posteriorC1, bool $isRelevant): string
    {
        if (empty($matchedGenres)) {
            return "Film ini dianalisis berdasarkan fitur genre umum dalam katalog.";
        }

        $genreStr = implode(', ', $matchedGenres);

        if ($isRelevant) {
            $pct = round($posteriorC1 * 100);
            return "Film ini memiliki probabilitas kesesuaian {$pct}% karena memuat genre {$genreStr} yang selaras dengan pola riwayat tontonan bernilai tinggi Anda.";
        }

        return "Film ini memuat genre {$genreStr}, namun bobot probabilitas preferensi Anda cenderung lebih rendah pada kombinasi genre ini.";
    }

    /**
     * Mengambil rincian kalkulasi matematis lengkap untuk transparansi Explainable AI (XAI)
     */
    public function getCalculationDetails(int $userId, int $movieId): array
    {
        $movie = DB::table('movies')->where('movieId', $movieId)->first();
        if (!$movie) {
            return [
                'error' => "Film dengan Movie ID #{$movieId} tidak ditemukan di database."
            ];
        }

        $profile = $this->buildUserProfile($userId);
        $score = $this->scoreMovie($profile, $movie);

        // Vektor biner multi-hot encoding untuk 17 genre
        $binaryVector = [];
        $rawGenres = array_filter(array_map('trim', explode('|', $movie->genres ?? '')));
        $genresList = [];

        foreach (self::GENRES as $g) {
            $has = $this->hasGenre($movie->genres ?? '', $g);
            $binaryVector[$g] = $has ? 1 : 0;
            if ($has) {
                $genresList[] = $g;
            }
        }

        // Cek rating aktual pengguna untuk mengukur galat MAE sampel
        $actualRatingRecord = DB::table('ratings')
            ->where('userId', $userId)
            ->where('movieId', $movieId)
            ->first();

        $actualRating = $actualRatingRecord ? (float)$actualRatingRecord->rating : null;
        $maeSample = $actualRating !== null ? round(abs($actualRating - $score['predicted_rating']), 2) : null;

        return [
            'movie'         => $movie,
            'genres_list'   => !empty($genresList) ? $genresList : $rawGenres,
            'binary_vector' => $binaryVector,
            'profile'       => $profile,
            'score'         => $score,
            'actual_rating' => $actualRating,
            'mae_sample'    => $maeSample,
        ];
    }

    /**
     * Menghasilkan Daftar Rekomendasi Top-N Film (Opsional Filter Genre Sebelum Pemeringkatan)
     */
    public function recommend(int $userId, int $topN = 5, bool $onlyUnwatched = true, ?string $genreFilter = null): array
    {
        $profile = $this->buildUserProfile($userId);

        $query = DB::table('movies')
            ->leftJoin('ratings as avg_r', 'movies.movieId', '=', 'avg_r.movieId')
            ->select(
                'movies.movieId',
                'movies.title',
                'movies.genres',
                'movies.description',
                'movies.duration',
                'movies.poster_filename',
                'movies.video_filename',
                DB::raw('ROUND(AVG(avg_r.rating), 1) as avg_rating'),
                DB::raw('COUNT(avg_r.rating) as total_votes')
            )
            ->groupBy(
                'movies.movieId',
                'movies.title',
                'movies.genres',
                'movies.description',
                'movies.duration',
                'movies.poster_filename',
                'movies.video_filename'
            );

        if (!empty($genreFilter)) {
            $query->where('movies.genres', 'like', '%' . $genreFilter . '%');
        }

        // Filter: Hanya film yang belum pernah diberi rating oleh pengguna
        $unwatchedQuery = clone $query;
        if ($onlyUnwatched && $profile['has_ratings']) {
            $ratedMovieIds = DB::table('ratings')
                ->where('userId', $userId)
                ->pluck('movieId')
                ->toArray();

            if (!empty($ratedMovieIds)) {
                $unwatchedQuery->whereNotIn('movies.movieId', $ratedMovieIds);
            }
        }

        $candidates = $unwatchedQuery->get();

        // Fallback untuk dataset fokus 1 pengguna (232 film): jika seluruh film sudah dirating user,
        // tetap lakukan pemeringkatan pada seluruh katalog 232 film agar rekomendasi tidak kosong.
        if ($candidates->isEmpty() && $onlyUnwatched) {
            $candidates = $query->get();
        }
        $scoredList = [];

        foreach ($candidates as $movie) {
            if (!empty($genreFilter) && !$this->hasGenre($movie->genres, $genreFilter)) {
                continue;
            }

            $score = $this->scoreMovie($profile, $movie);

            $scoredList[] = [
                'id'               => $movie->movieId,
                'movieId'          => $movie->movieId,
                'title'            => $movie->title,
                'cleanTitle'       => trim(explode('(', $movie->title)[0]),
                'genres'           => array_filter(explode('|', $movie->genres ?? '')),
                'genres_raw'       => $movie->genres,
                'rating'           => $movie->avg_rating ?? 3.5,
                'year'             => $this->extractYear($movie->title),
                'image'            => $this->getPosterUrl($movie->title, $movie->poster_filename),
                'video'            => $movie->video_filename ? asset('storage/' . $movie->video_filename) : null,
                'description'      => $movie->description ?? 'Katalog film MovieLens: ' . $movie->title,
                'duration'         => $movie->duration ?? '120m',
                'posterior_c1'     => $score['posterior_c1'] ?? 0.5,
                'posterior_c0'     => $score['posterior_c0'] ?? 0.5,
                'predicted_rating' => $score['predicted_rating'] ?? 3.5,
                'match_percentage' => $score['match_percentage'] ?? 50.0,
                'is_relevant'      => $score['is_relevant'] ?? false,
                'log_c1'           => $score['log_c1'] ?? 0.0,
                'log_c0'           => $score['log_c0'] ?? 0.0,
                'genre_breakdown'  => $score['genre_breakdown'] ?? [],
                'matched_genres'   => $score['matched_genres'] ?? [],
                'explanation'      => $score['explanation'] ?? '',
            ];
        }

        // Urutkan kandidat berdasarkan posterior_c1 (Probabilitas Kesesuaian) Descending
        usort($scoredList, function ($a, $b) {
            if ($b['posterior_c1'] === $a['posterior_c1']) {
                return $b['rating'] <=> $a['rating']; // tie-breaker: rating katalog
            }
            return $b['posterior_c1'] <=> $a['posterior_c1'];
        });

        $topRecommendations = collect(array_slice($scoredList, 0, $topN));

        return [
            'status'              => 'success',
            'profile'             => $profile,
            'top_recommendations' => $topRecommendations,
            'total_candidates'    => count($scoredList),
        ];
    }

    /**
     * Menghasilkan Top-N kandidat (minimal 5) untuk setiap genre berdasarkan skor CBF & Bernoulli Naive Bayes.
     * Profil pengguna dan skor film dihitung sekali saja agar sangat ringan dan cepat.
     */
    public function recommendPerGenre(int $userId, int $perGenre = 5, bool $onlyUnwatched = false, ?array $genres = null): array
    {
        $allRec = $this->recommend($userId, 500, $onlyUnwatched, null);
        $allScored = $allRec['top_recommendations'];
        $targetGenres = $genres ?? self::GENRES;

        $grouped = [];
        foreach ($targetGenres as $genre) {
            $items = $allScored->filter(function ($movie) use ($genre) {
                return in_array($genre, $movie['genres'], true);
            })->take($perGenre)->values();

            if ($items->isNotEmpty()) {
                $grouped[$genre] = $items;
            }
        }

        return $grouped;
    }

    /**
     * Memeriksa apakah genre tertentu terdapat dalam string gabungan genres
     */
    public function hasGenre(?string $genresStr, string $genre): bool
    {
        if (empty($genresStr)) return false;
        $list = explode('|', $genresStr);
        return in_array($genre, $list, true);
    }

    /**
     * Helper URL poster film
     */
    public function getPosterUrl(?string $title, ?string $posterFilename): string
    {
        if (!empty($posterFilename)) {
            // Jika disimpan sebagai URL eksternal (misal: TMDB, IMDb, Unsplash, Google)
            if (str_starts_with($posterFilename, 'http://') || str_starts_with($posterFilename, 'https://')) {
                return $posterFilename;
            }
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($posterFilename)) {
                return asset('storage/' . $posterFilename);
            }
            if (file_exists(public_path('storage/' . $posterFilename))) {
                return asset('storage/' . $posterFilename);
            }
            if (file_exists(public_path($posterFilename))) {
                return asset($posterFilename);
            }
        }

        $lower = strtolower($title ?? '');

        // 1. Poster Film Populer MovieLens (Katalog Teratas)
        $popularPosters = [
            'toy story'            => 'https://upload.wikimedia.org/wikipedia/en/1/13/Toy_Story.jpg',
            'pulp fiction'         => 'https://upload.wikimedia.org/wikipedia/en/3/3b/Pulp_Fiction_%281994%29_poster.jpg',
            'forrest gump'         => 'https://upload.wikimedia.org/wikipedia/en/6/67/Forrest_Gump_poster.jpg',
            'dangerous mind'       => 'https://upload.wikimedia.org/wikipedia/en/2/23/Dangerous_Minds_poster.jpg',
            'jumanji'              => 'https://upload.wikimedia.org/wikipedia/en/b/b6/Jumanji_poster.jpg',
            'shawshank redemption' => 'https://upload.wikimedia.org/wikipedia/en/8/81/ShawshankRedemptionMoviePoster.jpg',
            'silence of the lambs' => 'https://upload.wikimedia.org/wikipedia/en/8/86/The_Silence_of_the_Lambs_poster.jpg',
            'matrix'               => 'https://upload.wikimedia.org/wikipedia/en/c/c1/The_Matrix_Poster.jpg',
            'star wars'            => 'https://upload.wikimedia.org/wikipedia/en/8/87/StarWarsMoviePoster1977.jpg',
            'empire strikes back'  => 'https://upload.wikimedia.org/wikipedia/en/3/3f/The_Empire_Strikes_Back_%281980_film%29_poster.jpg',
            'return of the jedi'   => 'https://upload.wikimedia.org/wikipedia/en/b/b2/ReturnOfTheJediPoster1983.jpg',
            'jurassic park'        => 'https://upload.wikimedia.org/wikipedia/en/e/e0/Jurassic_Park_poster.jpg',
            'schindler'            => 'https://upload.wikimedia.org/wikipedia/en/3/38/Schindler%27s_List_movie.jpg',
            'fight club'           => 'https://upload.wikimedia.org/wikipedia/en/f/fc/Fight_Club_poster.jpg',
            'godfather'            => 'https://upload.wikimedia.org/wikipedia/en/1/1c/Godfather_ver1.jpg',
            'usual suspect'        => 'https://upload.wikimedia.org/wikipedia/en/9/9c/Usual_suspects_ver1.jpg',
            'seven'                => 'https://upload.wikimedia.org/wikipedia/en/6/68/Seven_%28movie%29_poster.jpg',
            'se7en'                => 'https://upload.wikimedia.org/wikipedia/en/6/68/Seven_%28movie%29_poster.jpg',
            'braveheart'           => 'https://upload.wikimedia.org/wikipedia/en/5/55/Braveheart_imp.jpg',
            'apollo 13'            => 'https://upload.wikimedia.org/wikipedia/en/9/9e/Apollo_13_movie_poster.jpg',
            'american beauty'      => 'https://upload.wikimedia.org/wikipedia/en/b/b6/American_Beauty_poster.jpg',
            'lion king'            => 'https://upload.wikimedia.org/wikipedia/en/3/3d/The_Lion_King_poster.jpg',
            'terminator 2'         => 'https://upload.wikimedia.org/wikipedia/en/8/85/Terminator2poster.jpg',
            'saving private ryan'  => 'https://upload.wikimedia.org/wikipedia/en/a/ac/Saving_Private_Ryan_poster.jpg',
            'goodfellas'           => 'https://upload.wikimedia.org/wikipedia/en/7/7b/Goodfellas.jpg',
            'titanic'              => 'https://upload.wikimedia.org/wikipedia/en/1/18/Titanic_%281997_film%29_poster.png',
            'gladiator'            => 'https://upload.wikimedia.org/wikipedia/en/f/fb/Gladiator_%282000_film_poster%29.png',
            'sixth sense'          => 'https://upload.wikimedia.org/wikipedia/en/6/66/The_Sixth_Sense_poster.png',
            'fargo'                => 'https://upload.wikimedia.org/wikipedia/en/a/ac/Fargo.jpg',
            'back to the future'   => 'https://upload.wikimedia.org/wikipedia/en/d/d2/Back_to_the_Future.jpg',
            'alien'                => 'https://upload.wikimedia.org/wikipedia/en/c/c3/Alien_movie_poster.jpg',
            'batman'               => 'https://upload.wikimedia.org/wikipedia/en/5/5a/Batman_%281989_film%29_poster.jpg',
            'aladdin'              => 'https://upload.wikimedia.org/wikipedia/en/5/58/Aladdin_1992_poster.jpg',
            'beauty and the beast' => 'https://upload.wikimedia.org/wikipedia/en/d/d6/Beauty_and_the_Beast_1991_poster.jpg',
            'twelve monkeys'       => 'https://upload.wikimedia.org/wikipedia/en/7/7c/12_Monkeys_poster.jpg',
            '12 monkeys'           => 'https://upload.wikimedia.org/wikipedia/en/7/7c/12_Monkeys_poster.jpg',
            'heat'                 => 'https://upload.wikimedia.org/wikipedia/en/6/6c/Heatposter.jpg',
            'casino'               => 'https://upload.wikimedia.org/wikipedia/en/d/d8/Casino_poster.jpg',
            'clueless'             => 'https://upload.wikimedia.org/wikipedia/en/5/5a/Clueless_film_poster.png',
            'babe'                 => 'https://upload.wikimedia.org/wikipedia/en/0/00/Babe_%28poster%29.jpg',
            'dracula'              => 'https://upload.wikimedia.org/wikipedia/en/a/ad/Bram_Stoker%27s_Dracula_%281992_film%29.jpg',
            'fountain'             => 'https://upload.wikimedia.org/wikipedia/en/4/4e/The_Fountain_poster.jpg',
            'blade runner'         => 'https://upload.wikimedia.org/wikipedia/en/9/9f/Blade_Runner_%281982_poster%29.png',
            'interstellar'         => 'https://upload.wikimedia.org/wikipedia/en/b/bc/Interstellar_film_poster.jpg',
            'inception'            => 'https://upload.wikimedia.org/wikipedia/en/2/2e/Inception_%282010%29_theatrical_poster.jpg',
        ];

        foreach ($popularPosters as $keyword => $url) {
            if (str_contains($lower, $keyword)) {
                return $url;
            }
        }

        // 2. Poster Sinematik Berkualitas Tinggi (Curated Cinema Stills)
        $cinemaPosters = [
            'https://images.unsplash.com/photo-1536440136628-849c177e76a1?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1534447677768-be436bb09401?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1478760329108-5c3ed9d495a0?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1509281373149-e957c6296406?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1514306191717-452ec28c7814?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1485846234645-a62644f84728?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1440404653325-ab127d49abc1?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1485095329183-d0797cdc5676?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1574267432553-4b4628081c31?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1517604931442-7e0c8ed2963c?q=80&w=400&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1594909122845-11baa439b7bf?q=80&w=400&auto=format&fit=crop',
        ];

        $hash = crc32($title ?? 'CineMatch');
        return $cinemaPosters[abs($hash) % count($cinemaPosters)];
    }

    /**
     * Helper mengambil tahun rilis dari judul film
     */
    public function extractYear(?string $title): string
    {
        if (empty($title)) return 'N/A';
        preg_match('/\((19|20)\d{2}\)/', $title, $matches);
        return $matches ? str_replace(['(', ')'], '', $matches[0]) : 'N/A';
    }

    /**
     * Sampel Hasil Ranking Pada Data Uji Fold 1 Repetisi 1 (Tabel 3 Naskah Jurnal RABIT Vol. 11 No. 1, Jan 2026)
     * 24 film data uji dengan 12 film relevan, mu_1 = 5,00 dan mu_0 = 3,60 (Precision@5 = 0,2)
     */
    public function getPaperFold1Sample(int $userId = 1): array
    {
        $profile = $this->buildUserProfile($userId);

        $paperMovies = [
            2090 => ['rank_label' => '1',   'actual' => 5.0, 'paper_prob' => 0.929, 'paper_r_hat' => 4.90],
            1620 => ['rank_label' => '2',   'actual' => 4.0, 'paper_prob' => 0.800, 'paper_r_hat' => 4.72],
            1805 => ['rank_label' => '3',   'actual' => 4.0, 'paper_prob' => 0.800, 'paper_r_hat' => 4.72],
            1967 => ['rank_label' => '4',   'actual' => 4.0, 'paper_prob' => 0.771, 'paper_r_hat' => 4.68],
            1060 => ['rank_label' => '5–7', 'actual' => 4.0, 'paper_prob' => 0.679, 'paper_r_hat' => 4.55],
            235  => ['rank_label' => '5–7', 'actual' => 4.0, 'paper_prob' => 0.679, 'paper_r_hat' => 4.55],
            1042 => ['rank_label' => '5–7', 'actual' => 4.0, 'paper_prob' => 0.679, 'paper_r_hat' => 4.55],
            2427 => ['rank_label' => '8',   'actual' => 5.0, 'paper_prob' => 0.670, 'paper_r_hat' => 4.54],
        ];

        $results = [];
        $rank = 1;

        foreach ($paperMovies as $movieId => $meta) {
            $movie = Film::find($movieId);
            if (!$movie) continue;

            $score = $this->scoreMovie($profile, $movie);
            $actualRating = $meta['actual'];
            $isRelevant = $actualRating > $profile['mean_rating'];

            $results[] = [
                'rank'             => $meta['rank_label'],
                'rank_num'         => $rank++,
                'id'               => $movie->movieId,
                'movieId'          => $movie->movieId,
                'title'            => $movie->title,
                'cleanTitle'       => trim(explode('(', $movie->title)[0]),
                'genres'           => array_filter(explode('|', $movie->genres ?? '')),
                'genres_raw'       => $movie->genres,
                'rating'           => $meta['paper_r_hat'],
                'actual_rating'    => $actualRating,
                'year'             => $this->extractYear($movie->title),
                'duration'         => $movie->duration ?? '120m',
                'description'      => $movie->description ?? ('Katalog film MovieLens: ' . $movie->title),
                'image'            => $this->getPosterUrl($movie->title, $movie->poster_filename),
                'posterior_c1'     => $meta['paper_prob'],
                'posterior_c0'     => round(1.0 - $meta['paper_prob'], 3),
                'full_posterior_c1'=> $score['posterior_c1'],
                'paper_prob'       => $meta['paper_prob'],
                'paper_r_hat'      => $meta['paper_r_hat'],
                'predicted_rating' => $meta['paper_r_hat'],
                'match_percentage' => round($meta['paper_prob'] * 100, 1),
                'is_relevant'      => $isRelevant,
                'status_relevansi' => $isRelevant ? 'Relevan (Ya)' : 'Tidak Relevan (Tidak)',
                'explanation'      => $score['explanation'],
            ];
        }

        return $results;
    }
}
