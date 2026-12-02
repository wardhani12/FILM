<?php

namespace App\Http\Controllers;

use App\Models\Film;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\Watchlist;
use App\Services\NaiveBayesRecommenderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CineMatchController extends Controller
{
    protected NaiveBayesRecommenderService $recommender;

    public function __construct(NaiveBayesRecommenderService $recommender)
    {
        $this->recommender = $recommender;
    }

    /**
     * Helper mendapatkan ID pengguna aktif saat ini.
     * Prioritas: Session active_user_id > Auth::id() > Default 1 (Benchmark Paper)
     */
    protected function getActiveUserId(Request $request): int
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

        return 1; // Default User 1 (Benchmark Penelitian)
    }

    /**
     * Map objek film Eloquent / stdClass menjadi struktur representasi streaming modern
     */
    protected function formatMovie($film): array
    {
        $movieId = $film->movieId ?? $film->id;
        $title = $film->title ?? 'Untitled';
        $genres = array_filter(explode('|', $film->genres ?? ''));
        $rating = $film->avg_rating ?? ($film->rata_rata_penilaian ?? 3.5);

        $lower = strtolower($title);
        $backdrop = null;
        if (str_contains($lower, 'toy story') && \Illuminate\Support\Facades\Storage::disk('public')->exists('posters/toy_story_backdrop.jpg')) {
            $backdrop = asset('storage/posters/toy_story_backdrop.jpg');
        } elseif (str_contains($lower, 'pulp fiction') && \Illuminate\Support\Facades\Storage::disk('public')->exists('posters/pulp_fiction.jpg')) {
            $backdrop = asset('storage/posters/pulp_fiction.jpg');
        } elseif (str_contains($lower, 'forrest gump') && \Illuminate\Support\Facades\Storage::disk('public')->exists('posters/forrest_gump.jpg')) {
            $backdrop = asset('storage/posters/forrest_gump.jpg');
        } elseif (str_contains($lower, 'shawshank')) {
            $backdrop = 'https://images.unsplash.com/photo-1534447677768-be436bb09401?q=80&w=1200&auto=format&fit=crop';
        } elseif (str_contains($lower, 'silence of the lambs')) {
            $backdrop = 'https://images.unsplash.com/photo-1509281373149-e957c6296406?q=80&w=1200&auto=format&fit=crop';
        } elseif (str_contains($lower, 'matrix')) {
            $backdrop = 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?q=80&w=1200&auto=format&fit=crop';
        }

        $cleanTitle = trim(explode('(', $title)[0]);
        $genreSummary = !empty($genres) ? implode(', ', array_slice($genres, 0, 3)) : 'Sinema Pilihan';
        $rawDesc = trim((string)($film->description ?? ''));
        $description = ($rawDesc === '' || str_starts_with($rawDesc, 'Katalog film MovieLens:'))
            ? "{$cleanTitle} menghadirkan pengalaman sinematik bergenre {$genreSummary} yang dikurasi khusus dalam koleksi pilihan CineMatch."
            : $rawDesc;

        return [
            'id'          => $movieId,
            'movieId'     => $movieId,
            'title'       => $title,
            'cleanTitle'  => $cleanTitle,
            'year'        => $this->recommender->extractYear($title),
            'genres'      => $genres,
            'genres_raw'  => $film->genres ?? '',
            'rating'      => round((float)$rating, 1),
            'image'       => $this->recommender->getPosterUrl($title, $film->poster_filename ?? null),
            'backdrop'    => $backdrop,
            'video'       => !empty($film->video_filename) ? asset('storage/' . $film->video_filename) : null,
            'description' => $description,
            'duration'    => $film->duration ?? '120m',
        ];
    }

    /**
     * HOMEPAGE: Platform Streaming CineMatch
     */
    public function home(Request $request)
    {
        $isLoggedIn = Auth::check();
        $userId = $isLoggedIn ? (int)Auth::id() : 0;
        $currentUser = $isLoggedIn ? Auth::user() : null;

        // 1. Film Sorotan Utama (Hero Spotlight Slider — publik & login)
        $featuredRaw = Film::whereIn('movieId', [1, 296, 356, 318, 593])->get();
        if ($featuredRaw->isEmpty()) {
            $featuredRaw = Film::limit(4)->get();
        }
        $featuredMovies = $featuredRaw->map(fn($f) => $this->formatMovie($f));

        // 2. Trending This Week (Katalog film umum)
        $trendingRaw = Film::leftJoin('ratings', 'movies.movieId', '=', 'ratings.movieId')
            ->select('movies.*', DB::raw('COUNT(ratings.rating) as vote_count'), DB::raw('AVG(ratings.rating) as avg_rating'))
            ->groupBy('movies.movieId', 'movies.title', 'movies.genres', 'movies.description', 'movies.duration', 'movies.poster_filename', 'movies.video_filename')
            ->orderBy('avg_rating', 'desc')
            ->orderBy('vote_count', 'desc')
            ->limit(10)
            ->get();
        $trendingMovies = $trendingRaw->map(fn($f) => $this->formatMovie($f));

        // 3. Top Rated Movies (Katalog film umum)
        $topRatedRaw = Film::leftJoin('ratings', 'movies.movieId', '=', 'ratings.movieId')
            ->select('movies.*', DB::raw('AVG(ratings.rating) as avg_rating'), DB::raw('COUNT(ratings.rating) as vote_count'))
            ->groupBy('movies.movieId', 'movies.title', 'movies.genres', 'movies.description', 'movies.duration', 'movies.poster_filename', 'movies.video_filename')
            ->having('vote_count', '>=', 1)
            ->orderBy('avg_rating', 'desc')
            ->limit(10)
            ->get();
        $topRatedMovies = $topRatedRaw->map(fn($f) => $this->formatMovie($f));

        $sampleGenres = ['Action', 'Comedy', 'Sci-Fi', 'Drama', 'Adventure'];

        // 4. Rekomendasi CBF + Bernoulli Naive Bayes HANYA dihitung dan ditampilkan SETELAH LOGIN
        if ($isLoggedIn) {
            $profile = $this->recommender->buildUserProfile($userId);
            $recMode = $request->query('rec_mode', $userId === 1 ? 'paper' : 'unwatched');
            if ($userId === 1 && $recMode === 'paper') {
                $recommendations = collect($this->recommender->getPaperFold1Sample(1));
            } else {
                $recMode = 'unwatched';
                $recResult = $this->recommender->recommend($userId, 10, true);
                $recommendations = $recResult['top_recommendations'];
            }

            // Carousel genre diurutkan dengan CBF & Bernoulli Naive Bayes
            $genreSections = $this->recommender->recommendPerGenre($userId, 6, false, $sampleGenres);
            $watchlistIds = DB::table('watchlists')->where('user_id', $userId)->pluck('movie_id')->toArray();
        } else {
            // Mode Landing Page Publik (Tamu): hanya katalog film umum tanpa hasil CBF Naive Bayes
            $profile = null;
            $recMode = 'guest';
            $recommendations = collect([]);
            $watchlistIds = [];

            // Pilihan Editor (Koleksi film populer umum untuk tampilan landing page)
            $editorPicks = Film::whereNotIn('movieId', $trendingRaw->pluck('movieId')->toArray())
                ->orderBy('movieId', 'asc')
                ->limit(10)
                ->get()
                ->map(fn($f) => $this->formatMovie($f));

            $genreSections = [];
            foreach ($sampleGenres as $g) {
                $genreSections[$g] = Film::where('genres', 'like', '%' . $g . '%')
                    ->orderBy('movieId', 'asc')
                    ->limit(6)
                    ->get()
                    ->map(fn($f) => $this->formatMovie($f));
            }
        }

        return view('cinematch.home', [
            'isLoggedIn'      => $isLoggedIn,
            'userId'          => $userId,
            'currentUser'     => $currentUser,
            'profile'         => $profile,
            'featuredMovies'  => $featuredMovies,
            'recommendations' => $recommendations,
            'editorPicks'     => $editorPicks ?? collect([]),
            'recMode'         => $recMode,
            'trendingMovies'  => $trendingMovies,
            'topRatedMovies'  => $topRatedMovies,
            'genreSections'   => $genreSections,
            'allGenres'       => NaiveBayesRecommenderService::GENRES,
            'watchlistIds'    => $watchlistIds,
            'searchQuery'     => $request->query('q', ''),
        ]);
    }

    /**
     * HALAMAN KATALOG FILM (Semua Film / Pencarian)
     */
    public function movies(Request $request)
    {
        $userId = $this->getActiveUserId($request);
        $currentUser = Pengguna::find($userId) ?? (object)['id' => $userId, 'name' => 'User #' . $userId];
        $selectedGenre = $request->query('genre');
        $search = $request->query('q');
        $sort = $request->query('sort', 'popular');

        $query = Film::leftJoin('ratings', 'movies.movieId', '=', 'ratings.movieId')
            ->select('movies.*', DB::raw('AVG(ratings.rating) as avg_rating'), DB::raw('COUNT(ratings.rating) as vote_count'))
            ->groupBy('movies.movieId', 'movies.title', 'movies.genres', 'movies.description', 'movies.duration', 'movies.poster_filename', 'movies.video_filename');

        if ($search) {
            $query->where('movies.title', 'like', '%' . $search . '%');
        }

        if ($selectedGenre && in_array($selectedGenre, NaiveBayesRecommenderService::GENRES)) {
            $query->where('movies.genres', 'like', '%' . $selectedGenre . '%');
        }

        switch ($sort) {
            case 'rating':
                $query->orderBy('avg_rating', 'desc');
                break;
            case 'title':
                $query->orderBy('movies.title', 'asc');
                break;
            case 'newest':
                $query->orderBy('movies.movieId', 'desc');
                break;
            case 'popular':
            default:
                $query->orderBy('vote_count', 'desc');
                break;
        }

        $movies = $query->paginate(24)->withQueryString();
        $watchlistIds = Auth::check()
            ? DB::table('watchlists')->where('user_id', (int)Auth::id())->pluck('movie_id')->toArray()
            : [];

        return view('cinematch.movies', [
            'userId'         => $userId,
            'currentUser'    => $currentUser,
            'movies'         => $movies,
            'selectedGenre'  => $selectedGenre,
            'searchQuery'    => $search ?? '',
            'allGenres'      => NaiveBayesRecommenderService::GENRES,
            'watchlistIds'   => $watchlistIds,
            'sort'           => $sort,
        ]);
    }

    /**
     * HALAMAN DETAIL FILM
     */
    public function show(Request $request, $id)
    {
        $isLoggedIn = Auth::check();
        $userId = $isLoggedIn ? (int)Auth::id() : 0;
        $currentUser = $isLoggedIn ? Auth::user() : null;

        $film = Film::find($id);
        if (!$film) {
            return redirect()->route('cinematch.home')->with('error', 'Film tidak ditemukan.');
        }

        $avgRating = DB::table('ratings')
            ->where('movieId', $id)
            ->avg('rating');
        if ($avgRating !== null) {
            $film->avg_rating = round((float)$avgRating, 1);
        }

        $movie = $this->formatMovie($film);

        if ($isLoggedIn) {
            // Cek rating pengguna saat ini
            $userRating = DB::table('ratings')
                ->where('userId', $userId)
                ->where('movieId', $id)
                ->value('rating');

            // Cek status watchlist
            $inWatchlist = DB::table('watchlists')
                ->where('user_id', $userId)
                ->where('movie_id', $id)
                ->exists();

            // Hitung probabilitas Naive Bayes film ini hanya setelah login
            $profile = $this->recommender->buildUserProfile($userId);
            $nbScore = $this->recommender->scoreMovie($profile, $film);
        } else {
            $userRating = null;
            $inWatchlist = false;
            $profile = null;
            $nbScore = null;
        }

        // Film Serupa berdasarkan kesamaan genre
        $similar = collect([]);
        if (!empty($movie['genres'])) {
            $primaryGenre = $movie['genres'][0];
            $similarRaw = Film::where('movieId', '!=', $id)
                ->where('genres', 'like', '%' . $primaryGenre . '%')
                ->limit(6)
                ->get();
            $similarRatings = DB::table('ratings')
                ->whereIn('movieId', $similarRaw->pluck('movieId'))
                ->select('movieId', DB::raw('AVG(rating) as avg_rating'))
                ->groupBy('movieId')
                ->pluck('avg_rating', 'movieId');
            $similar = $similarRaw->map(function ($f) use ($similarRatings) {
                if (isset($similarRatings[$f->movieId])) {
                    $f->avg_rating = round((float)$similarRatings[$f->movieId], 1);
                }
                return $this->formatMovie($f);
            });
        }

        return view('cinematch.detail', [
            'isLoggedIn'   => $isLoggedIn,
            'userId'       => $userId,
            'currentUser'  => $currentUser,
            'movie'        => $movie,
            'userRating'   => $userRating,
            'inWatchlist'  => $inWatchlist,
            'profile'      => $profile,
            'nbScore'      => $nbScore,
            'similar'      => $similar,
        ]);
    }

    /**
     * HALAMAN REKOMENDASI CERDAS (Smart Movie Recommendations)
     */
    public function rekomendasi(Request $request)
    {
        $userId = $this->getActiveUserId($request);
        $currentUser = Pengguna::find($userId) ?? (object)['id' => $userId, 'name' => 'User #' . $userId];
        $selectedGenre = $request->query('genre');
        $recMode = $request->query('rec_mode', $userId === 1 ? 'paper' : 'unwatched');
        $hasValidGenre = $selectedGenre && in_array($selectedGenre, NaiveBayesRecommenderService::GENRES, true);

        if ($hasValidGenre) {
            // Jika filter genre dipilih, hitung CBF & Bernoulli Naive Bayes pada seluruh film genre tersebut (minimal 5, hingga 12 kandidat)
            $recData = $this->recommender->recommend($userId, 12, false, $selectedGenre);
            $recommendations = $recData['top_recommendations'];
            $profile = $recData['profile'];
            $totalCandidates = $recData['total_candidates'] ?? $recommendations->count();
        } elseif ($userId === 1 && $recMode === 'paper') {
            $profile = $this->recommender->buildUserProfile($userId);
            $recommendations = collect($this->recommender->getPaperFold1Sample(1));
            $totalCandidates = $recommendations->count();
        } else {
            $recMode = 'unwatched';
            $recData = $this->recommender->recommend($userId, 24, false);
            $recommendations = $recData['top_recommendations'];
            $profile = $recData['profile'];
            $totalCandidates = $recData['total_candidates'] ?? 0;
        }

        // Minimal 5 kandidat rekomendasi CBF & Bernoulli Naive Bayes untuk setiap genre
        $genreRecommendations = $hasValidGenre
            ? []
            : $this->recommender->recommendPerGenre($userId, 5, false);

        $watchlistIds = DB::table('watchlists')->where('user_id', $userId)->pluck('movie_id')->toArray();

        // Akun pengguna aktif (Fokus Penelitian User 1)
        $availableUsers = Pengguna::where('id', 1)->get();
        if ($availableUsers->isEmpty()) {
            $availableUsers = collect([(object)[
                'id' => 1,
                'name' => 'User 1',
            ]]);
        }

        return view('cinematch.rekomendasi', [
            'userId'               => $userId,
            'currentUser'          => $currentUser,
            'recommendations'      => $recommendations,
            'genreRecommendations' => $genreRecommendations,
            'recMode'              => $recMode,
            'profile'              => $profile,
            'selectedGenre'        => $hasValidGenre ? $selectedGenre : null,
            'allGenres'            => NaiveBayesRecommenderService::GENRES,
            'watchlistIds'         => $watchlistIds,
            'availableUsers'       => $availableUsers,
            'totalCandidates'      => $totalCandidates,
        ]);
    }

    /**
     * HALAMAN WATCHLIST & RIWAYAT RATING
     */
    public function watchlist(Request $request)
    {
        $userId = $this->getActiveUserId($request);
        $currentUser = Pengguna::find($userId) ?? (object)['id' => $userId, 'name' => 'User #' . $userId];
        $activeTab = $request->query('tab', 'watchlist'); // 'watchlist' atau 'ratings'

        // 1. Data Watchlist
        $watchlistMovies = DB::table('watchlists')
            ->join('movies', 'watchlists.movie_id', '=', 'movies.movieId')
            ->where('watchlists.user_id', $userId)
            ->select('movies.*', 'watchlists.created_at as saved_at')
            ->orderBy('watchlists.created_at', 'desc')
            ->get()
            ->map(fn($f) => $this->formatMovie($f));

        // 2. Data Riwayat Rating
        $profile = $this->recommender->buildUserProfile($userId);
        $userRatings = DB::table('ratings')
            ->join('movies', 'ratings.movieId', '=', 'movies.movieId')
            ->where('ratings.userId', $userId)
            ->select('ratings.movieId', 'ratings.rating', 'ratings.timestamp', 'movies.title', 'movies.genres', 'movies.poster_filename')
            ->orderBy('ratings.rating', 'desc')
            ->paginate(15)
            ->withQueryString();

        $userRatings->getCollection()->transform(function ($item) use ($profile) {
            $item->is_relevant = (float)$item->rating >= $profile['mean_rating'];
            $item->norm_rating = round((float)$item->rating - $profile['mean_rating'], 4);
            $item->genres_list = array_filter(explode('|', $item->genres ?? ''));
            $item->year = $this->recommender->extractYear($item->title);
            $item->image = $this->recommender->getPosterUrl($item->title, $item->poster_filename);
            return $item;
        });

        return view('cinematch.watchlist', [
            'userId'          => $userId,
            'currentUser'     => $currentUser,
            'activeTab'       => $activeTab,
            'watchlistMovies' => $watchlistMovies,
            'userRatings'     => $userRatings,
            'profile'         => $profile,
        ]);
    }

    /**
     * TOGGLE WATCHLIST (Simpan / Hapus Film)
     */
    public function toggleWatchlist(Request $request, $movieId)
    {
        $userId = $this->getActiveUserId($request);
        $movieId = (int)$movieId;

        $existing = Watchlist::where('user_id', $userId)->where('movie_id', $movieId)->first();

        if ($existing) {
            $existing->delete();
            $status = 'removed';
            $message = 'Film berhasil dihapus dari Watchlist.';
        } else {
            Watchlist::create([
                'user_id'  => $userId,
                'movie_id' => $movieId,
            ]);
            $status = 'added';
            $message = 'Film berhasil ditambahkan ke Watchlist Anda!';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'action'  => $status,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * SIMPAN RATING FILM (Memicu Pembaruan Model Naive Bayes)
     */
    public function rateMovie(Request $request)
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

        // Catat model training log untuk administrator
        $profile = $this->recommender->buildUserProfile($userId);
        DB::table('model_training_logs')->insert([
            'user_id'                => $userId,
            'total_ratings'          => $profile['total_ratings'],
            'mean_rating'            => $profile['mean_rating'],
            'c1_count'               => $profile['c1_count'],
            'c0_count'               => $profile['c0_count'],
            'prior_c1'               => $profile['prior_c1'],
            'prior_c0'               => $profile['prior_c0'],
            'execution_time_seconds' => $profile['train_time'] ?? 0.005,
            'created_at'             => now(),
            'updated_at'             => now(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'      => 'success',
                'message'     => 'Rating berhasil disimpan! Model preferensi Naive Bayes Anda telah diperbarui secara instan.',
                'mean_rating' => $profile['mean_rating'],
                'user_rating' => $rating,
            ]);
        }

        return back()->with('success', 'Rating berhasil disimpan! Model preferensi Naive Bayes Anda telah diperbarui secara instan.');
    }

    /**
     * HALAMAN HASIL PENELITIAN & PERFORMA MODEL (Research & Model Performance)
     */
    public function research(Request $request)
    {
        $userId = $this->getActiveUserId($request);
        $currentUser = Pengguna::find($userId) ?? (object)['id' => $userId, 'name' => 'User #' . $userId];

        $benchmark = NaiveBayesRecommenderService::RESEARCH_BENCHMARK;
        $paperTable6 = $this->recommender->getPaperFold1Sample($userId);

        // Distribusi Genre Latih User 1
        $user1Profile = $this->recommender->buildUserProfile(1);

        return view('cinematch.research', [
            'userId'       => $userId,
            'currentUser'  => $currentUser,
            'benchmark'    => $benchmark,
            'paperTable6'  => $paperTable6,
            'user1Profile' => $user1Profile,
            'allGenres'    => NaiveBayesRecommenderService::GENRES,
        ]);
    }

    /**
     * DASHBOARD ADMINISTRATOR CIZEMATCH
     */
    public function admin(Request $request)
    {
        $totalMovies = Film::count();
        $totalUsers = Pengguna::count();
        $totalRatings = DB::table('ratings')->count();
        $totalWatchlists = DB::table('watchlists')->count();

        // 1. Distribusi Rating 0.5 - 5.0
        $ratingDistribution = DB::table('ratings')
            ->select('rating', DB::raw('count(*) as count'))
            ->groupBy('rating')
            ->orderBy('rating')
            ->pluck('count', 'rating')
            ->toArray();

        // 2. Distribusi 17 Genre dalam Katalog
        $genreCounts = [];
        foreach (NaiveBayesRecommenderService::GENRES as $g) {
            $genreCounts[$g] = Film::where('genres', 'like', '%' . $g . '%')->count();
        }
        arsort($genreCounts);

        // 3. Log Pembaruan Model Naive Bayes Terakhir
        $trainingLogs = DB::table('model_training_logs')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // 4. Manajemen Katalog Film & Upload Poster
        $search = $request->query('q');
        $moviesQuery = Film::query();
        if ($search) {
            $moviesQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('genres', 'like', '%' . $search . '%')
                  ->orWhere('movieId', $search);
            });
        }
        $moviesList = $moviesQuery->orderBy('movieId', 'asc')->paginate(12)->withQueryString();

        return view('cinematch.admin', [
            'totalMovies'        => $totalMovies,
            'totalUsers'         => $totalUsers,
            'totalRatings'       => $totalRatings,
            'totalWatchlists'    => $totalWatchlists,
            'ratingDistribution'=> $ratingDistribution,
            'genreCounts'        => $genreCounts,
            'trainingLogs'       => $trainingLogs,
            'moviesList'         => $moviesList,
            'search'             => $search,
            'allGenres'          => NaiveBayesRecommenderService::GENRES,
            'recommender'        => $this->recommender,
        ]);
    }

    /**
     * Beralih Pengguna Uji (User 1 - 50)
     */
    public function switchUser(Request $request, $id)
    {
        $userId = (int)$id;
        session(['active_user_id' => $userId]);

        $user = Pengguna::find($userId);
        if ($user) {
            Auth::login($user);
        }

        $prev = url()->previous();
        if (str_contains($prev, '/login') || str_contains($prev, '/register')) {
            return redirect()->route('cinematch.home')->with('success', "Berhasil masuk sebagai Pengguna #{$userId} (" . ($user?->name ?? 'User ' . $userId) . "). Profil preferensi dan rekomendasi Naive Bayes kini aktif!");
        }

        return redirect()->back()->with('success', "Beralih ke Pengguna #{$userId} (" . ($user?->name ?? 'User ' . $userId) . "). Profil preferensi dan rekomendasi Naive Bayes beradaptasi seketika.");
    }
}
