<?php

namespace App\Http\Controllers;

use App\Models\Film;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class FilmController extends Controller
{
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title'       => 'required|string|max:255',
                'genres'      => 'required|string',
                'description' => 'nullable|string|max:1000',
                'duration'    => 'nullable|string|max:20',
                'poster'      => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
                'poster_url'  => 'nullable|url|max:1000',
                'video'       => 'nullable|mimes:mp4,webm,ogg,avi,mov|max:512000', // max 500MB
            ]);

            $film = new Film();
            $film->title       = $validated['title'];
            $film->genres      = $validated['genres'];
            $film->description = $request->input('description') ?? ('Katalog film MovieLens: ' . $validated['title']);
            $film->duration    = $request->input('duration') ?? '120m';

            if ($request->hasFile('poster')) {
                $path = $request->file('poster')->store('posters', 'public');
                $film->poster_filename = $path;
            } elseif ($request->filled('poster_url')) {
                $film->poster_filename = $request->input('poster_url');
            }

            if ($request->hasFile('video')) {
                $path = $request->file('video')->store('videos', 'public');
                $film->video_filename = $path;
            }

            $film->save();

            return redirect()->back()->with('success', 'Film "' . $film->title . '" berhasil ditambahkan dengan poster!');
        } catch (\Exception $e) {
            Log::error("Film Store Error: " . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal menambahkan film: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $film = Film::findOrFail($id);

            $validated = $request->validate([
                'title'       => 'sometimes|required|string|max:255',
                'genres'      => 'sometimes|required|string',
                'description' => 'nullable|string|max:1000',
                'duration'    => 'nullable|string|max:20',
                'poster'      => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
                'poster_url'  => 'nullable|url|max:1000',
                'video'       => 'nullable|mimes:mp4,webm,ogg,avi,mov|max:512000',
            ]);

            if ($request->filled('title')) $film->title = $validated['title'];
            if ($request->filled('genres')) $film->genres = $validated['genres'];
            if ($request->has('description')) $film->description = $request->input('description');
            if ($request->has('duration')) $film->duration = $request->input('duration');

            if ($request->hasFile('poster')) {
                if ($film->poster_filename && !str_starts_with($film->poster_filename, 'http')) {
                    Storage::disk('public')->delete($film->poster_filename);
                }
                $film->poster_filename = $request->file('poster')->store('posters', 'public');
            } elseif ($request->filled('poster_url')) {
                $film->poster_filename = $request->input('poster_url');
            }

            if ($request->hasFile('video')) {
                if ($film->video_filename) Storage::disk('public')->delete($film->video_filename);
                $film->video_filename = $request->file('video')->store('videos', 'public');
            }

            $film->save();

            return redirect()->back()->with('success', 'Poster dan informasi film "' . $film->title . '" berhasil diperbarui!');
        } catch (\Exception $e) {
            Log::error("Film Update Error: " . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal memperbarui: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $film = Film::findOrFail($id);
            if ($film->poster_filename) Storage::disk('public')->delete($film->poster_filename);
            if ($film->video_filename)  Storage::disk('public')->delete($film->video_filename);
            $film->delete();
            return redirect('/admin')->with('success', 'Film berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect('/admin')->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }

    public function importExcel(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|max:51200'
            ]);

            $extension = strtolower($request->file('file')->getClientOriginalExtension());
            if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt'])) {
                return redirect('/admin')->with('error', 'Format file harus berupa file Excel (.xlsx, .xls) atau CSV (.csv).');
            }

            \Maatwebsite\Excel\Facades\Excel::import(new \App\Imports\ImporFilm, $request->file('file'));

            return redirect('/admin')->with('success', 'Dataset film berhasil diimpor ke sistem!');
        } catch (\Exception $e) {
            Log::error("Excel Import Error: " . $e->getMessage());
            return redirect('/admin')->with('error', 'Gagal mengimpor dataset: ' . $e->getMessage());
        }
    }

    /**
     * Menarik poster film otomatis dari Wikipedia sesuai judul
     */
    public function autoFetchPoster($id, Request $request)
    {
        try {
            $film = Film::findOrFail($id);
            $poster = \App\Console\Commands\FetchMoviePosters::fetchPosterFromWiki($film->title);

            if (!$poster) {
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Poster tidak ditemukan di ensiklopedia untuk judul ini.'], 404);
                }
                return redirect()->back()->with('error', "Poster tidak ditemukan secara otomatis untuk judul: {$film->title}. Anda dapat memasukkan URL poster manual.");
            }

            $film->poster_filename = $poster;
            $film->save();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'poster_url' => $poster,
                    'message' => 'Poster resmi berhasil ditemukan dan dipasang!'
                ]);
            }

            return redirect()->back()->with('success', "Poster resmi berhasil ditemukan dan dipasang untuk '{$film->title}'!");
        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Gagal menarik poster: ' . $e->getMessage());
        }
    }

    /**
     * Batch fetch poster film terpopuler / pertama
     */
    public function autoFetchPosterBatch(Request $request)
    {
        try {
            $limit = min(max((int)$request->input('limit', 20), 5), 100);
            \Artisan::call('films:fetch-posters', ['--limit' => $limit, '--popular' => true]);

            return redirect()->back()->with('success', "Penarikan otomatis {$limit} poster film berhasil dijalankan!");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menjalankan batch: ' . $e->getMessage());
        }
    }
}

