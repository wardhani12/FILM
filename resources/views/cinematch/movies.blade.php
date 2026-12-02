@extends('layouts.cinematch')

@section('title', 'Katalog Film — CineMatch')

@section('content')
<div class="pt-24 pb-20 container mx-auto px-4 md:px-8 max-w-7xl space-y-8">

    <!-- Header & Filter Bar -->
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-white/10 pb-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-black uppercase tracking-wider text-brand-primary">KATALOG SINEMA</span>
                </div>
                <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight mt-1">
                    Jelajahi Semua Film
                </h1>
                <p class="text-xs sm:text-sm text-white/50 mt-1">
                    Koleksi film pilihan dengan 17 kategori genre terkurasi untuk pengalaman menonton terbaik.
                </p>
            </div>

            <!-- Search & Sorting Bar -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <form action="{{ route('cinematch.movies') }}" method="GET" class="relative flex items-center flex-1 sm:w-72 md:w-80">
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    @if($selectedGenre)
                        <input type="hidden" name="genre" value="{{ $selectedGenre }}">
                    @endif
                    <input
                        type="text"
                        name="q"
                        value="{{ $searchQuery ?? '' }}"
                        placeholder="Cari judul film, genre..."
                        class="bg-[#141414] border border-white/10 hover:border-white/20 focus:border-brand-primary rounded-xl py-2 pl-9 pr-16 text-xs font-semibold text-white placeholder-white/40 focus:outline-none focus:ring-1 focus:ring-brand-primary w-full transition-all"
                    />
                    <button type="submit" class="absolute left-3 top-1/2 -translate-y-1/2 text-white/40 hover:text-brand-primary cursor-pointer p-0.5">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    </button>
                    <button
                        type="submit"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 bg-brand-primary hover:bg-brand-secondary text-white text-[11px] font-bold px-3 py-1 rounded-lg transition-all cursor-pointer shadow"
                    >
                        Cari
                    </button>
                </form>

                <!-- Sorting Dropdown -->
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="text-xs text-white/40 hidden md:inline">Urutkan:</span>
                    <select
                        onchange="window.location.href = this.value;"
                        class="bg-[#141414] border border-white/10 rounded-xl px-3 py-2 text-xs font-semibold text-white focus:outline-none focus:border-brand-primary cursor-pointer w-full sm:w-auto"
                    >
                        <option value="{{ route('cinematch.movies', array_merge(request()->query(), ['sort' => 'popular'])) }}" {{ $sort === 'popular' ? 'selected' : '' }}>Paling Populer</option>
                        <option value="{{ route('cinematch.movies', array_merge(request()->query(), ['sort' => 'rating'])) }}" {{ $sort === 'rating' ? 'selected' : '' }}>Rating Tertinggi</option>
                        <option value="{{ route('cinematch.movies', array_merge(request()->query(), ['sort' => 'newest'])) }}" {{ $sort === 'newest' ? 'selected' : '' }}>Terbaru Ditambahkan</option>
                        <option value="{{ route('cinematch.movies', array_merge(request()->query(), ['sort' => 'title'])) }}" {{ $sort === 'title' ? 'selected' : '' }}>Judul (A - Z)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- 17 Genre Filter Pills -->
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('cinematch.movies', ['sort' => $sort, 'q' => $searchQuery]) }}"
                class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all {{ empty($selectedGenre) ? 'bg-brand-primary text-white shadow-lg shadow-brand-primary/30' : 'bg-white/5 text-white/70 hover:bg-white/10 border border-white/10' }}"
            >
                Semua Genre
            </a>
            @foreach($allGenres as $g)
                <a
                    href="{{ route('cinematch.movies', ['genre' => $g, 'sort' => $sort, 'q' => $searchQuery]) }}"
                    class="px-3 py-1.5 rounded-full text-xs font-bold transition-all {{ $selectedGenre === $g ? 'bg-brand-primary text-white shadow-lg shadow-brand-primary/30' : 'bg-white/5 text-white/70 hover:bg-white/10 border border-white/10' }}"
                >
                    {{ $g }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Active Filter Info -->
    @if($searchQuery || $selectedGenre)
        <div class="flex items-center gap-2 text-xs text-white/60">
            <span>Filter Aktif:</span>
            @if($searchQuery)
                <span class="px-2.5 py-1 rounded-lg bg-white/10 text-white font-semibold">Pencarian: "{{ $searchQuery }}"</span>
            @endif
            @if($selectedGenre)
                <span class="px-2.5 py-1 rounded-lg bg-brand-primary/20 text-brand-primary font-semibold border border-brand-primary/30">Genre: {{ $selectedGenre }}</span>
            @endif
            <a href="{{ route('cinematch.movies') }}" class="text-brand-primary hover:underline ml-2">Reset Filter</a>
        </div>
    @endif

    <!-- Movie Grid -->
    @if($movies->count() === 0)
        <div class="py-24 text-center space-y-3">
            <i data-lucide="film" class="w-12 h-12 text-white/20 mx-auto"></i>
            <h3 class="text-lg font-bold text-white/60">Tidak ada film ditemukan</h3>
            <p class="text-xs text-white/40">Coba ubah kata kunci pencarian atau pilih genre yang berbeda.</p>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 sm:gap-6">
            @foreach($movies as $f)
                @php
                    $movieItem = [
                        'id'               => $f->movieId,
                        'movieId'          => $f->movieId,
                        'title'            => $f->title,
                        'cleanTitle'       => trim(explode('(', $f->title)[0]),
                        'year'             => preg_match('/\((19|20)\d{2}\)/', $f->title, $m) ? trim($m[0], '()') : 'N/A',
                        'genres'           => array_filter(explode('|', $f->genres ?? '')),
                        'rating'           => round((float)($f->avg_rating ?? 3.5), 1),
                        'image'            => (new \App\Services\NaiveBayesRecommenderService())->getPosterUrl($f->title, $f->poster_filename),
                    ];
                @endphp
                @include('components.cinematch.movie-card', ['movie' => $movieItem, 'watchlistIds' => $watchlistIds])
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="pt-10 flex justify-center">
            {{ $movies->links() }}
        </div>
    @endif

</div>
@endsection
