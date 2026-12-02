@extends('layouts.cinematch')

@section('title', 'CineMatch — Platform Streaming & Rekomendasi Film Naive Bayes')

@section('content')
<div class="space-y-12 sm:space-y-16 pb-20" x-data="{ heroIndex: 0, totalHero: {{ count($featuredMovies) }} }">

    <!-- HERO SECTION (PERSIS TAMPILAN SPOTLIGHT BANNER PADA REFERENCE IMAGE) -->
    @if(count($featuredMovies) > 0)
        @php
            $primaryHero = $featuredMovies[0];
        @endphp
        <section class="relative min-h-[82vh] lg:min-h-[88vh] w-full flex items-center overflow-hidden pt-20">

            <!-- Background Backdrop & Gradients -->
            @foreach($featuredMovies as $idx => $hero)
                <div
                    x-show="heroIndex === {{ $idx }}"
                    x-transition:enter="transition-opacity ease-out duration-700"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-in duration-500"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute inset-0 z-0"
                >
                    @php
                        $heroBackdrop = $hero['backdrop'] ?? $hero['image'];
                    @endphp
                    <img
                        src="{{ $heroBackdrop }}"
                        alt="{{ $hero['title'] }}"
                        class="w-full h-full object-cover object-center filter brightness-[0.65] scale-105"
                    />
                    <!-- Vignette & Fade Overlays -->
                    <div class="absolute inset-0 bg-gradient-to-r from-[#080808] via-[#080808]/80 to-transparent"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-[#080808] via-[#080808]/40 to-black/30"></div>
                </div>
            @endforeach

            <!-- Hero Content Container -->
            <div class="container mx-auto px-4 md:px-8 max-w-7xl relative z-10 py-12">
                @foreach($featuredMovies as $idx => $hero)
                    <div
                        x-show="heroIndex === {{ $idx }}"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 translate-y-4"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="max-w-2xl lg:max-w-3xl space-y-5"
                    >
                        <!-- Movie Meta Pills (Sesuai Reference Image: MOVIE, Year, Star Rating) -->
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-black uppercase tracking-wider bg-brand-primary text-white">
                                MOVIE
                            </span>
                            <span class="text-xs font-bold text-white/80">
                                {{ $hero['year'] ?: '2026' }}
                            </span>
                            <div class="flex items-center gap-1 text-xs font-bold text-amber-400">
                                <i data-lucide="star" class="w-3.5 h-3.5 fill-amber-400"></i>
                                <span>{{ $hero['rating'] ?: '8.2' }}</span>
                            </div>
                            @if(!empty($hero['genres']))
                                <span class="text-xs text-white/50 hidden sm:inline">•</span>
                                <span class="text-xs text-white/70 font-semibold hidden sm:inline">
                                    {{ implode(' • ', array_slice($hero['genres'], 0, 3)) }}
                                </span>
                            @endif
                        </div>

                        <!-- Massive Movie Title (Sesuai PROJECT HAIL MARY) -->
                        <h1 class="text-4xl sm:text-6xl lg:text-7xl font-black text-white tracking-tight uppercase leading-[1.05] drop-shadow-2xl">
                            {{ $hero['cleanTitle'] }}
                        </h1>

                        <!-- Synopsis Description (2-3 Baris) -->
                        <p class="text-sm sm:text-base text-white/75 line-clamp-3 leading-relaxed font-normal max-w-xl">
                            {{ $hero['description'] }}
                        </p>

                        <!-- Action Buttons -->
                        <div class="flex flex-wrap items-center gap-3 pt-3">
                            <!-- Play Button -->
                            <a
                                href="{{ route('cinematch.show', $hero['id']) }}"
                                class="flex items-center gap-2 bg-white hover:bg-white/90 text-black px-7 py-3 rounded-xl font-extrabold text-sm transition-all shadow-xl hover:scale-105 active:scale-95"
                            >
                                <i data-lucide="play" class="w-4 h-4 fill-black text-black"></i>
                                <span>Play</span>
                            </a>

                            <!-- More Info Button -->
                            <a
                                href="{{ route('cinematch.show', $hero['id']) }}"
                                class="flex items-center gap-2 bg-white/20 hover:bg-white/30 text-white backdrop-blur-md px-6 py-3 rounded-xl font-bold text-sm transition-all hover:scale-105 active:scale-95 border border-white/10"
                            >
                                <i data-lucide="info" class="w-4 h-4"></i>
                                <span>More Info</span>
                            </a>

                            <!-- Quick Watchlist -->
                            <form action="{{ route('cinematch.watchlist.toggle', $hero['id']) }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    class="flex items-center gap-2 bg-white/10 hover:bg-white/20 text-white backdrop-blur-md px-5 py-3 rounded-xl font-bold text-sm transition-all border border-white/10"
                                >
                                    <i data-lucide="{{ in_array($hero['id'], $watchlistIds) ? 'check' : 'plus' }}" class="w-4 h-4 {{ in_array($hero['id'], $watchlistIds) ? 'text-emerald-400' : '' }}"></i>
                                    <span>Watchlist</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach

                <!-- Slider Indicator Bars (Sesuai Bagian Kanan Bawah Hero pada Reference Image) -->
                <div class="flex items-center gap-2 pt-10">
                    @foreach($featuredMovies as $idx => $hero)
                        <button
                            @click="heroIndex = {{ $idx }}"
                            class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                            :class="heroIndex === {{ $idx }} ? 'w-8 bg-brand-primary shadow-[0_0_10px_rgba(229,9,20,0.8)]' : 'w-2 bg-white/30 hover:bg-white/60'"
                        ></button>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <div class="container mx-auto px-4 md:px-8 max-w-7xl space-y-14">

        <!-- SECTION 1: TRENDING THIS WEEK (PERSIS SEPERTI GAMBAR DI BAWAH HERO) -->
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="w-1 h-4 bg-brand-primary rounded-full"></div>
                        <span class="text-[11px] font-black uppercase tracking-widest text-brand-primary">TRENDING</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight flex items-center gap-3 mt-0.5">
                        Trending This Week
                        <a href="{{ route('cinematch.movies', ['sort' => 'popular']) }}" class="text-xs font-bold text-brand-primary hover:underline">All &rarr;</a>
                    </h2>
                </div>
            </div>

            <!-- Horizontal Carousel -->
            <div class="flex overflow-x-auto gap-4 sm:gap-5 pb-4 scrollbar-none snap-x snap-mandatory">
                @foreach($trendingMovies as $m)
                    <div class="snap-start flex-shrink-0 w-[145px] sm:w-[170px] md:w-[190px] lg:w-[210px]">
                        @include('components.cinematch.movie-card', ['movie' => $m, 'watchlistIds' => $watchlistIds])
                    </div>
                @endforeach
            </div>
        </section>

        <!-- SECTION 2: REKOMENDASI FILM UNTUK ANDA (AKTIF SETELAH LOGIN) -->
        @auth
            <section class="space-y-6 bg-gradient-to-br from-[#141414] via-[#101010] to-[#0a0a0a] border border-white/10 rounded-3xl p-6 sm:p-8 relative overflow-hidden">
                <div class="absolute -top-28 -right-28 w-72 h-72 bg-brand-primary/10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 relative z-10">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2">
                            <div class="w-1 h-4 bg-brand-primary rounded-full"></div>
                            <span class="text-[11px] font-bold uppercase tracking-widest text-brand-primary">REKOMENDASI PERSONAL</span>
                        </div>

                        <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                            Rekomendasi Film Untuk Anda
                        </h2>

                        <p class="text-xs sm:text-sm text-white/55 max-w-xl">
                            Kurasi film pilihan yang disesuaikan secara otomatis dengan riwayat tontonan dan preferensi genre Anda.
                        </p>
                    </div>

                    <div class="flex items-center gap-3 flex-wrap flex-shrink-0">
                        @if((int)$userId === 1)
                            <div class="inline-flex p-1 bg-black/60 border border-white/10 rounded-xl">
                                <a
                                    href="{{ route('cinematch.home', ['rec_mode' => 'paper']) }}"
                                    class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition-all {{ ($recMode ?? 'paper') === 'paper' ? 'bg-white text-black shadow-sm' : 'text-white/60 hover:text-white' }}"
                                >
                                    Rekomendasi Utama
                                </a>
                                <a
                                    href="{{ route('cinematch.home', ['rec_mode' => 'unwatched']) }}"
                                    class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition-all {{ ($recMode ?? 'paper') === 'unwatched' ? 'bg-white text-black shadow-sm' : 'text-white/60 hover:text-white' }}"
                                >
                                    Semua Katalog
                                </a>
                            </div>
                        @endif

                        <a
                            href="{{ route('cinematch.rekomendasi', ['rec_mode' => $recMode ?? 'paper']) }}"
                            class="px-4 py-2 bg-white/5 hover:bg-white/10 border border-white/10 text-white text-xs font-semibold rounded-xl transition-all flex items-center gap-1.5"
                        >
                            <span>Lihat Semua</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </div>

                <!-- Rekomendasi Grid / Carousel -->
                <div class="flex overflow-x-auto gap-4 sm:gap-5 pb-2 scrollbar-none snap-x snap-mandatory relative z-10">
                    @forelse($recommendations as $rec)
                        <div class="snap-start flex-shrink-0 w-[145px] sm:w-[170px] md:w-[190px] lg:w-[210px]">
                            @include('components.cinematch.movie-card', ['movie' => $rec, 'showMatch' => true, 'watchlistIds' => $watchlistIds])
                        </div>
                    @empty
                        <div class="w-full py-10 text-center text-white/40 text-xs">
                            Belum ada rekomendasi tersedia. Berikan rating pada beberapa film untuk memulai personalisasi.
                        </div>
                    @endforelse
                </div>
            </section>
        @else
            <!-- Guest Landing Section: Pilihan Editor (Katalog Umum Tanpa Skor CBF Naive Bayes) -->
            @if(!empty($editorPicks) && count($editorPicks) > 0)
                <section class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <div class="w-1 h-4 bg-white rounded-full"></div>
                                <span class="text-[11px] font-black uppercase tracking-widest text-white/70">KURASI SPESIAL</span>
                            </div>
                            <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-0.5">
                                Pilihan Editor
                            </h2>
                        </div>
                        <a href="{{ route('cinematch.movies') }}" class="text-xs font-semibold text-white/50 hover:text-white transition-colors">Lihat Semua &rarr;</a>
                    </div>

                    <div class="flex overflow-x-auto gap-4 sm:gap-5 pb-4 scrollbar-none snap-x snap-mandatory">
                        @foreach($editorPicks as $ep)
                            <div class="snap-start flex-shrink-0 w-[145px] sm:w-[170px] md:w-[190px] lg:w-[210px]">
                                @include('components.cinematch.movie-card', ['movie' => $ep, 'watchlistIds' => $watchlistIds])
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endauth

        <!-- SECTION 3: TOP RATED MOVIES -->
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="w-1 h-4 bg-amber-400 rounded-full"></div>
                        <span class="text-[11px] font-black uppercase tracking-widest text-amber-400">PILIHAN TERTINGGI</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight mt-0.5">
                        Top Rated Movies
                    </h2>
                </div>
                <a href="{{ route('cinematch.movies', ['sort' => 'rating']) }}" class="text-xs font-bold text-white/50 hover:text-white">Lihat Semua &rarr;</a>
            </div>

            <div class="flex overflow-x-auto gap-4 sm:gap-5 pb-4 scrollbar-none snap-x snap-mandatory">
                @foreach($topRatedMovies as $m)
                    <div class="snap-start flex-shrink-0 w-[145px] sm:w-[170px] md:w-[190px] lg:w-[210px]">
                        @include('components.cinematch.movie-card', ['movie' => $m, 'watchlistIds' => $watchlistIds])
                    </div>
                @endforeach
            </div>
        </section>

        <!-- SECTION 4: BROWSE BY GENRE -->
        <div class="space-y-10 pt-2">
            <div class="space-y-4 border-b border-white/10 pb-5">
                <div>
                    <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight">Jelajahi Berdasarkan Genre</h2>
                    <p class="text-xs text-white/50 mt-1">Pilih kategori genre untuk menelusuri koleksi film sesuai suasana hati Anda.</p>
                </div>
                <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
                    @foreach($allGenres as $g)
                        <a
                            href="{{ route('cinematch.movies', ['genre' => $g]) }}"
                            class="flex-shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/[0.06] hover:bg-white hover:text-black text-white/75 transition-all border border-white/10"
                        >
                            {{ $g }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Carousel per Genre -->
            @foreach($genreSections as $genreName => $genreMovies)
                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-black text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-brand-primary"></span>
                            <span>{{ $genreName }}</span>
                        </h3>
                        <a href="{{ auth()->check() ? route('cinematch.rekomendasi', ['genre' => $genreName]) : route('cinematch.movies', ['genre' => $genreName]) }}" class="text-xs font-semibold text-white/45 hover:text-white transition-colors">Lihat Semua &rarr;</a>
                    </div>

                    <div class="flex overflow-x-auto gap-4 sm:gap-5 pb-3 scrollbar-none snap-x snap-mandatory">
                        @foreach($genreMovies as $gm)
                            <div class="snap-start flex-shrink-0 w-[140px] sm:w-[160px] md:w-[180px]">
                                @include('components.cinematch.movie-card', ['movie' => $gm, 'showMatch' => auth()->check(), 'watchlistIds' => $watchlistIds])
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

    </div>
</div>
@endsection
