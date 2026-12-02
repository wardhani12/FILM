<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Film;

class FetchMoviePosters extends Command
{
    protected $signature = 'films:fetch-posters {--limit=50 : Jumlah film yang akan dicari posternya} {--popular : Prioritaskan film dengan rating terbanyak}';
    protected $description = 'Mencari dan memperbarui URL poster resmi film secara otomatis dari Wikipedia API sesuai judul';

    public function handle()
    {
        $limit = (int)$this->option('limit');
        $prioritizePopular = $this->option('popular');

        $this->info("=== MEMULAI PENARIKAN POSTER OTOMATIS (Limit: {$limit}) ===");

        $query = Film::where(function ($q) {
            $q->whereNull('poster_filename')
              ->orWhere('poster_filename', '');
        });

        if ($prioritizePopular) {
            // Prioritaskan film yang sering dirating oleh pengguna
            $popularIds = \Illuminate\Support\Facades\DB::table('ratings')
                ->select('movieId')
                ->groupBy('movieId')
                ->orderByRaw('COUNT(*) DESC')
                ->limit($limit * 3)
                ->pluck('movieId')
                ->toArray();

            $query->whereIn('movieId', $popularIds);
        } else {
            $query->orderBy('movieId', 'asc');
        }

        $films = $query->limit($limit)->get();
        $totalFound = 0;
        $totalChecked = 0;

        foreach ($films as $film) {
            $totalChecked++;
            $this->output->write("(#{$film->movieId}) {$film->title} ... ");

            $poster = $this->fetchPosterFromWiki($film->title);
            if ($poster) {
                // Simpan URL poster ke database
                Film::where('movieId', $film->movieId)->update(['poster_filename' => $poster]);
                $this->info("✓ DITEMUKAN");
                $totalFound++;
            } else {
                $this->warn("✗ Tidak ada poster");
            }

            usleep(100000); // 0.1s jeda sopan
        }

        $this->info("\n=== SELESAI ===");
        $this->info("Berhasil memperbarui: {$totalFound} dari {$totalChecked} film yang diperiksa.");
        return 0;
    }

    public static function fetchPosterFromWiki(string $title): ?string
    {
        // 1. Bersihkan judul dari format MovieLens:
        // "American President, The (1995)" -> "The American President"
        // "Twelve Monkeys (a.k.a. 12 Monkeys) (1995)" -> "12 Monkeys" / "Twelve Monkeys"
        $year = '';
        if (preg_match('/\((19|20)\d{2}\)/', $title, $ym)) {
            $year = trim($ym[0], '()');
        }

        $clean = trim(preg_replace('/\s*\(.*?\)/', '', $title));
        if (preg_match('/^(.*),\s*The$/i', $clean, $m)) {
            $clean = 'The ' . trim($m[1]);
        } elseif (preg_match('/^(.*),\s*A$/i', $clean, $m)) {
            $clean = 'A ' . trim($m[1]);
        } elseif (preg_match('/^(.*),\s*An$/i', $clean, $m)) {
            $clean = 'An ' . trim($m[1]);
        }

        // Variasi slug kandidat Wikipedia (prioritaskan film bertahun agar tidak bentrok dengan kata benda umum)
        $slugBase = str_replace(' ', '_', $clean);
        $candidates = [];
        if (!empty($year)) {
            $candidates[] = $slugBase . '_(' . $year . '_film)';
            $candidates[] = $slugBase . '_(' . $year . ')';
        }
        $candidates[] = $slugBase . '_(film)';
        
        // Jika ada a.k.a, coba versi a.k.a juga
        if (preg_match('/a\.k\.a\.\s*([^)]+)/i', $title, $am)) {
            $aka = trim($am[1]);
            $akaBase = str_replace(' ', '_', $aka);
            if (!empty($year)) {
                $candidates[] = $akaBase . '_(' . $year . '_film)';
            }
            $candidates[] = $akaBase . '_(film)';
            $candidates[] = $akaBase;
        }

        $candidates[] = $slugBase;

        foreach ($candidates as $slug) {
            $url = "https://en.wikipedia.org/api/rest_v1/page/summary/" . rawurlencode($slug);
            $poster = self::extractPosterFromSummaryUrl($url);
            if ($poster) {
                return $poster;
            }
        }

        // Fallback: Gunakan Wikipedia Search API (menangani tanda baca, subjudul, bahasa asing, dll.)
        $searchQueries = [];
        if (!empty($year)) {
            $searchQueries[] = $clean . ' ' . $year . ' film';
        }
        $searchQueries[] = $clean . ' film';
        if (preg_match('/a\.k\.a\.\s*([^)]+)/i', $title, $am)) {
            $searchQueries[] = trim($am[1]) . ' ' . $year . ' film';
        }

        foreach ($searchQueries as $sq) {
            $searchUrl = 'https://en.wikipedia.org/w/api.php?action=query&generator=search&gsrsearch='
                . rawurlencode(trim($sq))
                . '&gsrlimit=3&prop=pageimages&piprop=thumbnail&pithumbsize=500&format=json';
            $json = self::wikiGet($searchUrl);
            if ($json) {
                $data = json_decode($json, true);
                $pages = $data['query']['pages'] ?? [];
                // Urutkan berdasarkan index hasil pencarian tertinggi
                usort($pages, fn($a, $b) => ($a['index'] ?? 99) <=> ($b['index'] ?? 99));
                foreach ($pages as $page) {
                    $src = $page['thumbnail']['source'] ?? null;
                    if ($src && self::isValidPosterUrl($src)) {
                        return strtok($src, '?');
                    }
                }
            }
        }

        return null;
    }

    private static function extractPosterFromSummaryUrl(string $url): ?string
    {
        $json = self::wikiGet($url);
        if (!$json) {
            return null;
        }
        $data = json_decode($json, true);
        if (($data['type'] ?? '') === 'disambiguation') {
            return null;
        }
        $src = $data['thumbnail']['source'] ?? ($data['originalimage']['source'] ?? null);
        if ($src && self::isValidPosterUrl($src)) {
            return strtok($src, '?');
        }
        return null;
    }

    private static function wikiGet(string $url): ?string
    {
        $opts = [
            'http' => [
                'method'  => 'GET',
                'header'  => "User-Agent: CineMatch/1.0 (academic-research@cinematch.local)\r\n",
                'timeout' => 5,
            ],
        ];
        $ctx = stream_context_create($opts);
        $res = @file_get_contents($url, false, $ctx);
        return $res === false ? null : $res;
    }

    private static function isValidPosterUrl(string $src): bool
    {
        $lowerSrc = strtolower($src);
        return !str_contains($lowerSrc, 'wikipedia-logo')
            && !str_contains($lowerSrc, '.svg')
            && !str_contains($lowerSrc, 'question_mark')
            && !str_contains($lowerSrc, 'difference_between')
            && !str_contains($lowerSrc, 'diagram')
            && !str_contains($lowerSrc, 'commons-logo');
    }
}
