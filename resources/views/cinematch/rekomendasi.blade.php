@extends('layouts.cinematch')

@section('title', 'Smart Movie Recommendations — CineMatch')

@section('content')
<div class="pt-24 pb-20 container mx-auto px-4 md:px-8 max-w-7xl space-y-8">

    <!-- Header & Compact Summary -->
    <div class="bg-gradient-to-br from-[#141414] via-[#101010] to-[#0a0a0a] border border-white/10 rounded-3xl p-6 sm:p-8 relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-brand-primary/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 relative z-10">
            <div class="space-y-2.5 max-w-2xl">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 bg-brand-primary rounded-full"></div>
                    <span class="text-[11px] font-bold uppercase tracking-widest text-brand-primary">REKOMENDASI PERSONAL</span>
                </div>

                <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight">
                    Pilihan Terbaik Untuk Anda
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if((int)$userId === 1)
                    <div class="inline-flex p-1 bg-black/60 border border-white/10 rounded-xl">
                        <a
                            href="{{ route('cinematch.rekomendasi', ['rec_mode' => 'paper']) }}"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-all {{ ($recMode ?? 'paper') === 'paper' ? 'bg-white text-black shadow-sm' : 'text-white/60 hover:text-white' }}"
                        >
                            Rekomendasi Utama
                        </a>
                        <a
                            href="{{ route('cinematch.rekomendasi', ['rec_mode' => 'unwatched']) }}"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-all {{ ($recMode ?? 'paper') === 'unwatched' ? 'bg-white text-black shadow-sm' : 'text-white/60 hover:text-white' }}"
                        >
                            Semua Katalog
                        </a>
                    </div>
                @endif

                <a
                    href="{{ route('cinematch.research') }}"
                    class="px-4 py-2.5 bg-white/5 hover:bg-white/10 border border-white/10 rounded-xl text-xs font-semibold text-white/80 hover:text-white transition-all inline-flex items-center gap-1.5"
                >
                    <i data-lucide="bar-chart-2" class="w-3.5 h-3.5"></i>
                    <span>Evaluasi Model</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Genre Filter Bar -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
        <a
            href="{{ route('cinematch.rekomendasi', ['rec_mode' => $recMode ?? 'paper']) }}"
            class="flex-shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all {{ empty($selectedGenre) ? 'bg-white text-black shadow-sm' : 'bg-white/[0.06] text-white/70 hover:bg-white/10 hover:text-white border border-white/10' }}"
        >
            Semua Genre
        </a>
        @foreach($allGenres as $g)
            <a
                href="{{ route('cinematch.rekomendasi', ['rec_mode' => $recMode ?? 'paper', 'genre' => $g]) }}"
                class="flex-shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all {{ $selectedGenre === $g ? 'bg-white text-black shadow-sm' : 'bg-white/[0.06] text-white/70 hover:bg-white/10 hover:text-white border border-white/10' }}"
            >
                {{ $g }}
            </a>
        @endforeach
    </div>

    <!-- Recommendations Grid -->
    <div>
        <div class="flex items-center justify-between pb-4">
            <h2 class="text-lg font-black text-white flex items-center gap-2">
                <span>{{ $selectedGenre ? 'Rekomendasi Genre ' . $selectedGenre : 'Daftar Peringkat Rekomendasi Top-N' }}</span>
                <span class="text-xs text-white/40 font-normal">({{ count($recommendations) }} film disajikan dari {{ $totalCandidates }} kandidat)</span>
            </h2>
        </div>

        @if(count($recommendations) === 0)
            <div class="py-20 text-center space-y-3 bg-[#121212] rounded-3xl border border-white/5">
                <i data-lucide="sparkles" class="w-12 h-12 text-white/20 mx-auto"></i>
                <h3 class="text-base font-bold text-white/70">Belum ada rekomendasi yang cocok dengan filter</h3>
                <p class="text-xs text-white/40">Coba pilih genre lain atau tambahkan rating untuk memperluas cakupan preferensi.</p>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 sm:gap-6">
                @foreach($recommendations as $index => $rec)
                    @include('components.cinematch.movie-card', ['movie' => $rec, 'showMatch' => true, 'watchlistIds' => $watchlistIds])
                @endforeach
            </div>
        @endif
    </div>

    <!-- Top-5 Rekomendasi per Genre (CBF & Bernoulli Naive Bayes) -->
    @if(!empty($genreRecommendations))
        <div class="space-y-10 pt-8 border-t border-white/10">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-4 bg-brand-primary rounded-full"></div>
                    <span class="text-[11px] font-bold uppercase tracking-widest text-brand-primary">KURASI PER KATEGORI</span>
                </div>
                <h2 class="text-2xl font-black text-white tracking-tight">Rekomendasi Terbaik per Genre</h2>
            </div>

            @foreach($genreRecommendations as $genreName => $items)
                <section class="space-y-3.5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2.5">
                            <span>{{ $genreName }}</span>
                            <span class="text-[11px] font-medium text-white/40">Top {{ count($items) }}</span>
                        </h3>
                        <a
                            href="{{ route('cinematch.rekomendasi', ['rec_mode' => $recMode ?? 'paper', 'genre' => $genreName]) }}"
                            class="text-xs font-semibold text-white/50 hover:text-white transition-colors"
                        >
                            Lihat Semua &rarr;
                        </a>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4 sm:gap-5">
                        @foreach($items as $item)
                            @include('components.cinematch.movie-card', ['movie' => $item, 'showMatch' => true, 'watchlistIds' => $watchlistIds])
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif

</div>
@endsection
