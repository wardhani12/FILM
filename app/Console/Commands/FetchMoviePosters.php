<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Film;

class FetchMoviePosters extends Command
{
    protected $signature = 'films:fetch-posters
        {--limit=250 : Jumlah film yang akan dicari posternya}
        {--popular : Prioritaskan film dengan rating terbanyak}
        {--check-urls : Sekalian cek URL eksternal yang rusak/404 dan tarik ulang}';
    protected $description = 'Mencari dan memperbarui URL poster resmi film secara otomatis dari Wikipedia API (termasuk file lokal yang hilang atau URL rusak)';

    public function handle()
    {
        $limit = (int)$this->option('limit');
        $prioritizePopular = (bool)$this->option('popular');
        $checkUrls = (bool)$this->option('check-urls');

        $this->info("=== MEMULAI PENARIKAN POSTER OTOMATIS (Limit: {$limit}) ===");

        $query = Film::query();

        if ($prioritizePopular) {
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

        $allFilms = $query->get();
        $candidates = [];

        foreach ($allFilms as $film) {
            $pf = trim((string)($film->poster_filename ?? ''));

            if ($pf === '') {
                $candidates[] = ['film' => $film, 'reason' => 'kosong'];
                continue;
            }

            $isUrl = str_starts_with($pf, 'http://') || str_starts_with($pf, 'https://');

            if (!$isUrl) {
                $exists = \Illuminate\Support\Facades\Storage::disk('public')->exists($pf)
                    || file_exists(public_path('storage/' . $pf))
                    || file_exists(public_path($pf));
                if (!$exists) {
                    $candidates[] = ['film' => $film, 'reason' => 'file lokal hilang'];
                }
                continue;
            }

            if ($checkUrls && !self::isUrlReachable($pf)) {
                $candidates[] = ['film' => $film, 'reason' => 'URL rusak'];
            }
        }

        $candidates = array_slice($candidates, 0, $limit);
        $totalFound = 0;
        $totalChecked = 0;

        $this->info('Ditemukan ' . count($candidates) . ' film yang perlu diperbarui posternya.');

        foreach ($candidates as $item) {
            $film = $item['film'];
            $reason = $item['reason'];
            $totalChecked++;
            $this->output->write("(#{$film->movieId}) [{$reason}] {$film->title} ... ");

            $poster = self::fetchPosterFromWiki($film->title);
            if ($poster) {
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
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_USERAGENT      => 'CineMatch/1.0 (https://rahmadeka.site; academic-research@rahmadeka.site)',
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($res !== false && $code >= 200 && $code < 300) {
                return $res;
            }
            return null;
        }

        $opts = [
            'http' => [
                'method'  => 'GET',
                'header'  => "User-Agent: CineMatch/1.0 (https://rahmadeka.site; academic-research@rahmadeka.site)\r\n",
                'timeout' => 8,
            ],
        ];
        $ctx = stream_context_create($opts);
        $res = @file_get_contents($url, false, $ctx);
        return $res === false ? null : $res;
    }

    private static function isUrlReachable(string $url): bool
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_NOBODY         => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => 6,
                CURLOPT_USERAGENT      => 'CineMatch/1.0 (https://rahmadeka.site; academic-research@rahmadeka.site)',
            ]);
            curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $code >= 200 && $code < 400;
        }

        $headers = @get_headers($url);
        return is_array($headers) && isset($headers[0]) && preg_match('/\s(200|301|302)\s/', $headers[0]) === 1;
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
