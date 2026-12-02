@extends('layouts.cinematch')

@section('title', ($movie['cleanTitle'] ?? $movie['title']) . ' — CineMatch')

@section('content')
<div class="pt-20 pb-20 space-y-12">

    <!-- HERO BACKDROP & MOVIE HEADER -->
    <div class="relative min-h-[55vh] lg:min-h-[65vh] flex items-end overflow-hidden pb-12">
        <div class="absolute inset-0 z-0">
            @php
                $backdropUrl = str_contains(strtolower($movie['title']), 'toy story')
                    ? asset('storage/posters/toy_story_backdrop.jpg')
                    : $movie['image'];
            @endphp
            <img
                src="{{ $backdropUrl }}"
                alt="{{ $movie['title'] }}"
                class="w-full h-full object-cover object-center filter brightness-[0.55] scale-105"
            />
            <div class="absolute inset-0 bg-gradient-to-t from-[#080808] via-[#080808]/70 to-black/30"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-[#080808] via-transparent to-transparent"></div>
        </div>

        <div class="container mx-auto px-4 md:px-8 max-w-7xl relative z-10">
            <div class="flex flex-col md:flex-row items-start md:items-end gap-8">
                <!-- Movie Poster Card -->
                <div class="w-48 sm:w-56 md:w-64 aspect-[2/3] rounded-3xl overflow-hidden bg-[#141414] shadow-2xl border-2 border-white/10 flex-shrink-0">
                    <img src="{{ $movie['image'] }}" alt="{{ $movie['title'] }}" class="w-full h-full object-cover" />
                </div>

                <!-- Info Block -->
                <div class="space-y-4 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-brand-primary text-white">
                            FILM
                        </span>
                        <span class="text-xs font-bold text-white/70 bg-white/10 px-3 py-1 rounded-full">
                            {{ $movie['year'] }}
                        </span>
                        <span class="text-xs font-bold text-white/70 bg-white/10 px-3 py-1 rounded-full">
                            {{ $movie['duration'] }}
                        </span>
                        <div class="flex items-center gap-1.5 bg-black/60 px-3 py-1 rounded-full border border-white/10 text-amber-400 text-xs font-bold">
                            <i data-lucide="star" class="w-3.5 h-3.5 fill-amber-400"></i>
                            <span>{{ $movie['rating'] ?: 'N/A' }} / 5.0</span>
                        </div>
                    </div>

                    <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black text-white uppercase tracking-tight leading-tight">
                        {{ $movie['cleanTitle'] }}
                    </h1>

                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach($movie['genres'] as $genre)
                            <a
                                href="{{ route('cinematch.movies', ['genre' => $genre]) }}"
                                class="px-3 py-1 rounded-full text-xs font-semibold bg-white/10 hover:bg-brand-primary text-white/80 hover:text-white transition-all border border-white/10"
                            >
                                {{ $genre }}
                            </a>
                        @endforeach
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-3 pt-3">
                        <!-- Play Button -->
                        <a
                            href="{{ route('watch', $movie['id']) }}"
                            class="flex items-center gap-2 bg-white hover:bg-white/90 text-black px-7 py-3.5 rounded-2xl font-black text-xs sm:text-sm transition-all shadow-xl hover:scale-105 active:scale-95"
                        >
                            <i data-lucide="play" class="w-4 h-4 fill-black text-black"></i>
                            <span>Putar Film</span>
                        </a>

                        <!-- Watchlist Toggle Form -->
                        <form action="{{ route('cinematch.watchlist.toggle', $movie['id']) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="flex items-center gap-2 px-6 py-3.5 rounded-2xl font-black text-xs sm:text-sm transition-all shadow-lg {{ $inWatchlist ? 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-emerald-600/30' : 'bg-white/10 hover:bg-white/20 text-white border border-white/15' }}"
                            >
                                <i data-lucide="{{ $inWatchlist ? 'check' : 'plus' }}" class="w-4 h-4"></i>
                                <span>{{ $inWatchlist ? 'Tersimpan di Watchlist' : 'Tambah ke Watchlist' }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN DETAIL CONTENT -->
    <div class="container mx-auto px-4 md:px-8 max-w-7xl">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

            <!-- Left Col (8 cols): Synopsis + Personal Naive Bayes Explanation + Rating Widget -->
            <div class="lg:col-span-8 space-y-8">

                <!-- Sinopsis -->
                <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-brand-primary flex items-center gap-2">
                        <i data-lucide="align-left" class="w-4 h-4"></i>
                        <span>Sinopsis Film</span>
                    </h3>
                    <p class="text-white/80 text-sm sm:text-base leading-relaxed">
                        {{ $movie['description'] }}
                    </p>
                </div>

                @auth
                    <!-- PERSONAL NAIVE BAYES EXPLANATION -->
                    <div class="bg-[#121212] border border-white/10 rounded-3xl p-6 sm:p-8 space-y-4">
                        <div class="flex items-center justify-between border-b border-white/[0.08] pb-3.5">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="sparkles" class="w-4 h-4 text-brand-primary"></i>
                                <h3 class="text-xs font-bold text-white uppercase tracking-wider">Analisis Kecocokan Personal</h3>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $nbScore['is_relevant'] ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25' : 'bg-white/5 text-white/60 border border-white/10' }}">
                                {{ $nbScore['is_relevant'] ? 'Direkomendasikan' : 'Kesesuaian Rendah' }}
                            </span>
                        </div>

                        <p class="text-xs sm:text-sm text-white/80 leading-relaxed">
                            {{ $nbScore['explanation'] }}
                        </p>

                        <!-- Score Metrics Grid -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                            <div class="bg-black/40 border border-white/5 rounded-2xl p-3 text-center">
                                <span class="text-[10px] font-bold text-white/50 uppercase block">Probabilitas $P(C_1|x)$</span>
                                <span class="text-lg font-black text-cyan-400 font-mono mt-1 block">{{ number_format($nbScore['posterior_c1'], 4) }}</span>
                                <span class="text-[9px] text-white/40">{{ $nbScore['match_percentage'] }}% Kesesuaian</span>
                            </div>
                            <div class="bg-black/40 border border-white/5 rounded-2xl p-3 text-center">
                                <span class="text-[10px] font-bold text-white/50 uppercase block">Prediksi Rating $\hat{r}$</span>
                                <span class="text-lg font-black text-amber-400 font-mono mt-1 block">★ {{ $nbScore['predicted_rating'] }}</span>
                                <span class="text-[9px] text-white/40">Skala 1.0 - 5.0</span>
                            </div>
                            <div class="bg-black/40 border border-white/5 rounded-2xl p-3 text-center">
                                <span class="text-[10px] font-bold text-white/50 uppercase block">Rerata Personal $\bar{r}_u$</span>
                                <span class="text-lg font-black text-white font-mono mt-1 block">{{ $profile['mean_rating'] }}</span>
                                <span class="text-[9px] text-white/40">Ambang Batas ($C_1$)</span>
                            </div>
                            <div class="bg-black/40 border border-white/5 rounded-2xl p-3 text-center">
                                <span class="text-[10px] font-bold text-white/50 uppercase block">Prior $P(C_1)$</span>
                                <span class="text-lg font-black text-emerald-400 font-mono mt-1 block">{{ number_format($profile['prior_c1'], 2) }}</span>
                                <span class="text-[9px] text-white/40">Bobot Awal Pengguna</span>
                            </div>
                        </div>
                    </div>

                    <!-- INTERACTIVE 1-5 STAR RATING WIDGET -->
                    <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wider text-white flex items-center gap-2">
                                    <i data-lucide="star" class="w-4 h-4 text-amber-400 fill-amber-400"></i>
                                    <span>Berikan Rating Anda</span>
                                </h3>
                                <p class="text-xs text-white/50 mt-1">
                                    Setiap rating yang Anda berikan akan langsung memperbarui profil preferensi dan rekomendasi Naive Bayes Anda secara instan.
                                </p>
                            </div>
                            @if($userRating)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-400/10 text-amber-400 border border-amber-400/30">
                                    Rating Anda: ★ {{ $userRating }}
                                </span>
                            @endif
                        </div>

                        <!-- 1 - 5 Stars Selector Form -->
                        <form action="{{ route('cinematch.rate') }}" method="POST" class="pt-2">
                            @csrf
                            <input type="hidden" name="movieId" value="{{ $movie['id'] }}" />

                            <div class="flex flex-wrap items-center gap-2">
                                @foreach([1.0, 2.0, 3.0, 4.0, 5.0] as $starVal)
                                    <button
                                        type="submit"
                                        name="rating"
                                        value="{{ $starVal }}"
                                        class="flex items-center gap-1.5 px-4 py-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer {{ (float)$userRating === (float)$starVal ? 'bg-amber-400 text-black border-amber-400 shadow-lg shadow-amber-400/30' : 'bg-white/5 hover:bg-white/10 text-white/80 border-white/10' }}"
                                    >
                                        <i data-lucide="star" class="w-3.5 h-3.5 {{ (float)$userRating === (float)$starVal ? 'fill-black text-black' : 'fill-amber-400 text-amber-400' }}"></i>
                                        <span>{{ $starVal }} Bintang</span>
                                    </button>
                                @endforeach
                            </div>
                        </form>
                    </div>
                @else
                    <div class="bg-[#121212] border border-white/10 rounded-3xl p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <h3 class="text-sm font-bold text-white">Ingin Tahu Seberapa Cocok Film Ini Dengan Selera Anda?</h3>
                            <p class="text-xs text-white/55">Masuk untuk melihat rekomendasi personal dan memberikan rating pada film ini.</p>
                        </div>
                        <a href="{{ route('login') }}" class="px-5 py-2.5 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-bold rounded-xl transition-all flex-shrink-0 text-center">
                            Masuk Sekarang
                        </a>
                    </div>
                @endauth

            </div>

            <!-- Right Col (4 cols): Metadata Details & Quick Paper Transparency -->
            <div class="lg:col-span-4 space-y-6">

                <!-- Metadata Box -->
                <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 space-y-4">
                    <h4 class="text-xs font-black uppercase tracking-wider text-white/40 pb-2 border-b border-white/5">
                        Informasi Teknis Film
                    </h4>

                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between py-1 border-b border-white/5">
                            <span class="text-white/40">Movie ID</span>
                            <span class="font-mono text-cyan-400 font-bold">#{{ $movie['id'] }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-white/5">
                            <span class="text-white/40">Tahun Rilis</span>
                            <span class="text-white font-semibold">{{ $movie['year'] }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-white/5">
                            <span class="text-white/40">Durasi</span>
                            <span class="text-white font-semibold">{{ $movie['duration'] }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-white/5">
                            <span class="text-white/40">Dataset Sumber</span>
                            <span class="text-white font-semibold">MovieLens Small</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-white/5">
                            <span class="text-white/40">Model Fitur</span>
                            <span class="text-white font-semibold">17 Genre Multi-Hot</span>
                        </div>
                    </div>
                </div>

                @auth
                <!-- Evaluasi Sistem Dark Glass Widget -->
                <div class="bg-[#121212] border border-white/10 rounded-3xl p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-white/[0.08]">
                        <div class="flex items-center gap-2">
                            <i data-lucide="bar-chart-2" class="w-4 h-4 text-brand-primary"></i>
                            <h4 class="font-bold text-white text-xs uppercase tracking-wider">Performa Model</h4>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white/[0.06] text-white/60 border border-white/10">
                            10-Fold CV
                        </span>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-white/55">Precision@5</span>
                            <span class="font-bold text-white font-mono">0.702</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-white/55">Recall@5</span>
                            <span class="font-bold text-white font-mono">0.285</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-white/55">MAP</span>
                            <span class="font-bold text-white font-mono">0.686</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-white/55">NDCG@5</span>
                            <span class="font-bold text-emerald-400 font-mono">0.713</span>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-white/[0.08]">
                            <span class="text-white/55">MAE</span>
                            <span class="font-bold text-white font-mono">0.626</span>
                        </div>
                    </div>

                    <div class="pt-2">
                        <a href="{{ route('cinematch.research') }}" class="block text-center py-2.5 px-3 rounded-xl bg-white/[0.06] hover:bg-white/10 border border-white/10 text-white text-xs font-semibold transition-all">
                            Lihat Laporan Evaluasi &rarr;
                        </a>
                    </div>
                </div>
                @endauth

            </div>
        </div>

        <!-- SIMILAR MOVIES CAROUSEL -->
        @if(count($similar) > 0)
            <div class="space-y-4 pt-16">
                <div class="flex items-center gap-2">
                    <div class="w-1 h-5 bg-brand-primary rounded-full"></div>
                    <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight">Film dengan Genre Serupa</h2>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    @foreach($similar as $sim)
                        @include('components.cinematch.movie-card', ['movie' => $sim, 'watchlistIds' => []])
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</div>
@endsection
