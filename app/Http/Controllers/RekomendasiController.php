<?php

namespace App\Http\Controllers;

use App\Models\Film;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Services\NaiveBayesRecommenderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RekomendasiController extends Controller
{
    protected NaiveBayesRecommenderService $recommender;

    public function __construct(NaiveBayesRecommenderService $recommender)
    {
        $this->recommender = $recommender;
    }

    /**
     * Helper mendapatkan ID pengguna aktif saat ini.
     * Prioritas: Session / Query Parameter ?userId=... > Auth::id() > Default 1 (Benchmark Paper)
     */
    private function getActiveUserId(Request $request): int
    {
        if ($request->has('userId') && is_numeric($request->query('userId'))) {
            $id = (int)$request->query('userId');
            session(['active_user_id' => $id]);
            return $id;
        }

        if (session()->has('active_user_id')) {
            return (int)session('active_user_id');
        }

        if (Auth::check()) {
            return (int)Auth::id();
        }

        return 1; // Default: User 1 (Subjek Eksperimen RABIT Journal)
    }

    /**
     * Dashboard Sistem Rekomendasi Film Berbasis Naive Bayes (Top-N)
     */
    public function index(Request $request)
    {
        $userId = $this->getActiveUserId($request);
        $user = Pengguna::find($userId) ?? (object)['id' => $userId, 'name' => 'User ' . $userId, 'email' => 'user' . $userId . '@example.com'];
        $mode = $request->query('mode', $userId === 1 ? 'paper_fold1' : 'unwatched'); // 'paper_fold1' atau 'unwatched'

        // Ambil profil preferensi pengguna
        $profile = $this->recommender->buildUserProfile($userId);

        // Filter Genre jika dipilih pengguna
        $selectedGenre = $request->query('genre');
        $hasValidGenre = $selectedGenre && $selectedGenre !== 'all' && in_array($selectedGenre, NaiveBayesRecommenderService::GENRES, true);

        if ($hasValidGenre) {
            // Hitung CBF & Naive Bayes pada seluruh kandidat genre tersebut (minimal 5 hingga 12 kandidat)
            $recData = $this->recommender->recommend($userId, 12, false, $selectedGenre);
            $recommendations = $recData['top_recommendations'];
            $profile = $recData['profile'];
            $totalCandidates = $recData['total_candidates'] ?? $recommendations->count();
        } elseif ($mode === 'paper_fold1') {
            // Mode Naskah Paper: Tabel 3 Contoh Rekomendasi Pada Data Uji (Fold 1 Repetisi Pertama)
            $sample = $this->recommender->getPaperFold1Sample($userId);
            $recommendations = collect($sample);
            $totalCandidates = count($sample);
        } else {
            // Mode Katalog: Rekomendasi CBF & Naive Bayes seluruh katalog
            $recData = $this->recommender->recommend($userId, 20, false);
            $recommendations = $recData['top_recommendations'];
            $profile = $recData['profile'];
            $totalCandidates = $recData['total_candidates'] ?? 0;
        }

        // Filter Pencarian Judul Film
        $searchQuery = $request->query('q', '');
        if (!empty($searchQuery)) {
            $qLower = strtolower($searchQuery);
            $recommendations = $recommendations->filter(function ($item) use ($qLower) {
                return str_contains(strtolower($item['title']), $qLower);
            })->values();
        }

        // Daftar subjek pengguna penelitian (Fokus User 1)
        $availableUsers = Pengguna::where('id', 1)->get();
        if ($availableUsers->isEmpty()) {
            $availableUsers = collect([(object)[
                'id' => 1,
                'name' => 'User 1',
                'email' => 'user1@example.com'
            ]]);
        }

        return view('halaman.rekomendasi', [
            'userId'          => $userId,
            'currentUser'     => $user,
            'availableUsers'  => $availableUsers,
            'profile'         => $profile,
            'recommendations' => $recommendations,
            'selectedGenre'   => $selectedGenre,
            'allGenres'       => NaiveBayesRecommenderService::GENRES,
            'searchQuery'     => $searchQuery,
            'totalCandidates' => $totalCandidates,
            'mode'            => $mode,
        ]);
    }

    /**
     * Halaman Pengelolaan Profil Preferensi Rating Pengguna
     */
    public function preferensi(Request $request)
    {
        $userId = $this->getActiveUserId($request);
        $user = Pengguna::find($userId) ?? (object)['id' => $userId, 'name' => 'User ' . $userId];

        $profile = $this->recommender->buildUserProfile($userId);

        // Ambil histori rating pengguna
        $ratingsQuery = DB::table('ratings')
            ->join('movies', 'ratings.movieId', '=', 'movies.movieId')
            ->where('ratings.userId', $userId)
            ->select('ratings.userId', 'ratings.movieId', 'ratings.rating', 'ratings.timestamp', 'movies.title', 'movies.genres');

        if ($request->filled('q')) {
            $q = $request->query('q');
            $ratingsQuery->where('movies.title', 'like', '%' . $q . '%');
        }

        $ratings = $ratingsQuery->orderBy('ratings.rating', 'desc')->paginate(20)->withQueryString();

        // Hitung rating ternormalisasi & label kelas untuk setiap baris
        $ratings->getCollection()->transform(function ($item) use ($profile) {
            $mean = $profile['mean_rating'] ?? 3.5;
            $item->norm = round($item->rating - $mean, 4);
            $item->is_relevant = $item->rating >= $mean;
            $item->label = $item->is_relevant ? 'C1 (Relevan)' : 'C0 (Tidak Relevan)';
            $item->genres_list = array_filter(explode('|', $item->genres ?? ''));
            return $item;
        });

        // Daftar film untuk pilihan input rating baru (20 film terpopuler/pertama)
        $ratedIds = DB::table('ratings')->where('userId', $userId)->pluck('movieId')->toArray();
        $unratedMovies = Film::whereNotIn('movieId', $ratedIds)->limit(50)->get();

        return view('halaman.preferensi', [
            'userId'        => $userId,
            'currentUser'   => $user,
            'profile'       => $profile,
            'ratings'       => $ratings,
            'unratedMovies' => $unratedMovies,
            'searchQuery'   => $request->query('q', ''),
        ]);
    }

    /**
     * Simpan / Perbarui Rating Eksplisit Pengguna
     */
    public function simpanRating(Request $request)
    {
        $request->validate([
            'movieId' => 'required|integer|exists:movies,movieId',
            'rating'  => 'required|numeric|min:0.5|max:5.0',
        ]);

        $userId = $this->getActiveUserId($request);
        $movieId = (int)$request->input('movieId');
        $rating = (float)$request->input('rating');

        DB::table('ratings')->updateOrInsert(
            ['userId' => $userId, 'movieId' => $movieId],
            [
                'rating'    => $rating,
                'timestamp' => time(),
            ]
        );

        return back()->with('success', 'Rating berhasil disimpan! Model Naive Bayes & profil preferensi Anda telah diperbarui secara instan.');
    }

    /**
     * Hapus Rating dari Riwayat Pengguna
     */
    public function hapusRating(Request $request, $movieId)
    {
        $userId = $this->getActiveUserId($request);

        DB::table('ratings')
            ->where('userId', $userId)
            ->where('movieId', (int)$movieId)
            ->delete();

        return back()->with('success', 'Rating berhasil dihapus.');
    }

    /**
     * Beralih Pengguna Aktif (Tester Eksperimen Skripsi 50 User)
     */
    public function gantiUser(Request $request, $id)
    {
        $userId = (int)$id;
        session(['active_user_id' => $userId]);

        $user = Pengguna::find($userId);
        if ($user) {
            Auth::login($user);
        }

        return redirect()->route('rekomendasi.index', ['userId' => $userId])
            ->with('success', "Beralih ke Pengguna #$userId ({$user?->name}). Rekomendasi dihitung ulang berdasarkan profil preferensi unik pengguna ini.");
    }

    /**
     * Halaman Transparansi Perhitungan Matematis Naive Bayes
     * Menampilkan pembuktian rumus Prior, Likelihood Laplace, Posterior & Rating Prediksi
     */
    public function hitungDetail(Request $request, $movieId = null)
    {
        $userId = $this->getActiveUserId($request);
        $user = Pengguna::find($userId) ?? (object)['id' => $userId, 'name' => 'User ' . $userId];

        // Jika movieId belum ditentukan, ambil film rekomendasi teratas atau film pertama
        if (!$movieId) {
            $rec = $this->recommender->recommend($userId, 1, false);
            $first = $rec['top_recommendations']->first();
            $movieId = $first ? ($first['movieId'] ?? $first['id']) : 1;
        }

        $details = $this->recommender->getCalculationDetails($userId, (int)$movieId);

        // Ambil daftar film untuk selector transparansi
        $popularMovies = Film::limit(30)->get();

        return view('halaman.perhitungan', [
            'userId'        => $userId,
            'currentUser'   => $user,
            'movieId'       => $movieId,
            'details'       => $details,
            'popularMovies' => $popularMovies,
            'genres'        => NaiveBayesRecommenderService::GENRES,
        ]);
    }

    /**
     * Halaman Hasil Evaluasi Kinerja Model (10-Fold Repeated Cross-Validation)
     * Menampilkan Tabel 4 & Tabel 3 dari Naskah Publikasi Ilmiah RABIT Journal Vol. 11 No. 1 (Januari 2026)
     */
    public function evaluasi(Request $request)
    {
        $userId = $this->getActiveUserId($request);

        // Data hasil evaluasi empiris Tabel 4 naskah publikasi (n = 100 fold, definisi relevan r >= 5)
        $metrics = [
            [
                'name'        => 'Precision at 5 (Precision@5)',
                'acronym'     => 'Precision@5',
                'model_score' => '0,702 ± 0,197',
                'baseline'    => '0,535 ± 0,095',
                'comparison'  => 'Ranking Acak (200 permutasi/fold)',
                'diff'        => '+0,167 (+31,2%)',
                'status'      => 'Unggul Signifikan (p < 0,001)',
                'desc'        => 'Rata-rata 70,2% dari 5 film teratas terbukti relevan (rating 5), unggul signifikan dibanding ranking acak (0,535).'
            ],
            [
                'name'        => 'Recall at 5 (Recall@5)',
                'acronym'     => 'Recall@5',
                'model_score' => '0,285 ± 0,075',
                'baseline'    => '0,216 ± 0,006',
                'comparison'  => 'Ranking Acak (200 permutasi/fold)',
                'diff'        => '+0,069 (+31,9%)',
                'status'      => 'Unggul Konsisten',
                'desc'        => 'Proporsi film relevan yang masuk Top-5 (dibatasi struktural 5/12 ≈ 0,42 karena ~12 film relevan per fold).'
            ],
            [
                'name'        => 'Recall at 10 (Recall@10)',
                'acronym'     => 'Recall@10',
                'model_score' => '0,500 ± 0,089',
                'baseline'    => '0,431 ± 0,010',
                'comparison'  => 'Ranking Acak (200 permutasi/fold)',
                'diff'        => '+0,069 (+16,0%)',
                'status'      => 'Unggul Konsisten',
                'desc'        => 'Tepat 50,0% film relevan berhasil masuk dalam 10 rekomendasi teratas pada setiap fold uji.'
            ],
            [
                'name'        => 'F1-Score at 5 (F1@5)',
                'acronym'     => 'F1@5',
                'model_score' => '0,403 ± 0,103',
                'baseline'    => '0,305 ± 0,019',
                'comparison'  => 'Ranking Acak (200 permutasi/fold)',
                'diff'        => '+0,098 (+32,1%)',
                'status'      => 'Unggul Konsisten',
                'desc'        => 'Keseimbangan harmonik Precision@5 dan Recall@5 yang unggul jauh di atas ranking acak (0,305).'
            ],
            [
                'name'        => 'Normalized Discounted Cumulative Gain (NDCG@5)',
                'acronym'     => 'NDCG@5',
                'model_score' => '0,713 ± 0,208',
                'baseline'    => '0,535 ± 0,095',
                'comparison'  => 'Ranking Acak (200 permutasi/fold)',
                'diff'        => '+0,178 (+33,3%)',
                'status'      => 'Unggul Signifikan (p < 0,001)',
                'desc'        => 'Mengukur ketepatan posisi film relevan di peringkat puncak dengan diskonto logaritmik.'
            ],
            [
                'name'        => 'Mean Average Precision (MAP)',
                'acronym'     => 'MAP',
                'model_score' => '0,686 ± 0,123',
                'baseline'    => '0,592 ± 0,083',
                'comparison'  => 'Ranking Acak (200 permutasi/fold)',
                'diff'        => '+0,094 (+15,9%)',
                'status'      => 'Unggul Signifikan (p < 0,001)',
                'desc'        => 'Menilai kualitas pemeringkatan keseluruhan di setiap posisi ditemukannya film relevan pada seluruh fold.'
            ],
            [
                'name'        => 'Mean Absolute Error (MAE)',
                'acronym'     => 'MAE',
                'model_score' => '0,626 ± 0,099',
                'baseline'    => '0,680 ± 0,096',
                'comparison'  => 'Prediktor Rata-rata Rating Data Latih',
                'diff'        => '-7,9% (Galat Lebih Rendah)',
                'status'      => 'Lebih Akurat',
                'desc'        => 'Estimasi rating dengan Persamaan (6) menurunkan galat dari 0,680 menjadi 0,626 (selisih ~0,63 poin skala 1,0–5,0).'
            ],
        ];

        $paperTable6 = $this->recommender->getPaperFold1Sample($userId);

        return view('halaman.evaluasi', [
            'userId'      => $userId,
            'metrics'     => $metrics,
            'paperTable6' => $paperTable6,
        ]);
    }

    /**
     * Endpoint API JSON Cepat untuk Modal Pop-up Evaluasi & Perhitungan Film
     */
    public function quickCalc(Request $request, $movieId)
    {
        $userId = $this->getActiveUserId($request);
        $film = Film::with('penilaian')->find($movieId);

        if (!$film) {
            return response()->json(['status' => 'error', 'message' => 'Film tidak ditemukan'], 404);
        }

        $profile = $this->recommender->buildUserProfile($userId);
        $score = $this->recommender->scoreMovie($profile, $film);

        return response()->json([
            'status' => 'success',
            'movie' => [
                'id'          => $film->movieId,
                'movieId'     => $film->movieId,
                'title'       => $film->title,
                'cleanTitle'  => trim(explode('(', $film->title)[0]),
                'year'        => $this->recommender->extractYear($film->title),
                'genres'      => array_filter(explode('|', $film->genres ?? '')),
                'rating'      => $film->rata_rata_penilaian,
                'image'       => $this->recommender->getPosterUrl($film->title, $film->poster_filename),
                'description' => $film->description ?? ("Film sinema pilihan dari katalog MovieLens dengan kombinasi genre " . implode(', ', array_slice(array_filter(explode('|', $film->genres ?? '')), 0, 3)) . "."),
                'duration'    => $film->duration ?? '115m',
                'video'       => $film->video_filename ? asset('storage/' . $film->video_filename) : null,
            ],
            'evaluasi' => [
                'title'       => 'Evaluasi Naskah Ilmiah (10-Fold CV)',
                'precision_5' => '0.700',
                'recall_5'    => '0.283',
                'map_5'       => '0.607',
                'ndcg_5'      => '0.896',
                'mae'         => '0.624',
            ],
            'perhitungan' => [
                'posterior_c1'     => $score['posterior_c1'],
                'posterior_c0'     => $score['posterior_c0'],
                'predicted_rating' => $score['predicted_rating'],
                'match_percentage' => $score['match_percentage'],
                'is_relevant'      => $score['is_relevant'],
                'status_relevan'   => $score['is_relevant'] ? 'Relevan (C₁)' : 'Tidak Relevan (C₀)',
                'mean_rating'      => $profile['mean_rating'],
                'genre_breakdown'  => array_values(array_filter($score['genre_breakdown'] ?? [], fn($g) => $g['is_present'])),
            ],
            'userId' => $userId,
        ]);
    }
}

