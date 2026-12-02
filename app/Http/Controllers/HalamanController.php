<?php

namespace App\Http\Controllers;

use App\Models\Film;
use App\Services\NaiveBayesRecommenderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HalamanController extends Controller
{
    protected NaiveBayesRecommenderService $recommender;

    public function __construct(NaiveBayesRecommenderService $recommender)
    {
        $this->recommender = $recommender;
    }

    private function petakanFilm(Film $film): array
    {
        return [
            'id'          => $film->movieId,
            'title'       => $film->title,
            'cleanTitle'  => trim(explode('(', $film->title)[0]),
            'genres'      => array_filter(explode('|', $film->genres ?? '')),
            'rating'      => $film->rata_rata_penilaian,
            'year'        => $this->ambilTahun($film->title),
            'image'       => $this->recommender->getPosterUrl($film->title, $film->poster_filename),
            'video'       => $film->video_filename ? asset('storage/' . $film->video_filename) : null,
            'description' => $film->description ?? 'An amazing film waiting to be explored.',
            'duration'    => $film->duration ?? '120m',
        ];
    }

    public function login()
    {
        if (Auth::check()) return redirect('/home');
        return view('halaman.masuk');
    }

    public function register()
    {
        if (Auth::check()) return redirect('/home');
        return view('halaman.daftar');
    }

    public function watch($id)
    {
        try {
            $film = Film::with('penilaian')->findOrFail($id);
            $mapped = $this->petakanFilm($film);

            $genres = array_filter(explode('|', $film->genres ?? ''));
            $related = collect([]);
            if (!empty($genres)) {
                $related = Film::with('penilaian')
                    ->where('movieId', '!=', $id)
                    ->where(function ($q) use ($genres) {
                        foreach ($genres as $genre) {
                            $q->orWhere('genres', 'like', '%' . $genre . '%');
                        }
                    })
                    ->limit(12)
                    ->get()
                    ->map(fn($m) => $this->petakanFilm($m));
            }

            return view('halaman.tonton', [
                'movie'   => $mapped,
                'related' => $related,
            ]);
        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Film tidak ditemukan.');
        }
    }

    private function ambilTahun($title): string
    {
        preg_match('/\((19|20)\d{2}\)/', $title, $matches);
        return $matches ? str_replace(['(', ')'], '', $matches[0]) : 'N/A';
    }
}
