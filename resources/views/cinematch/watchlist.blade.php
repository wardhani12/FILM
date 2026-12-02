@extends('layouts.cinematch')

@section('title', 'Watchlist & Riwayat Rating — CineMatch')

@section('content')
<div class="pt-24 pb-20 container mx-auto px-4 md:px-8 max-w-7xl space-y-8">

    <!-- Header & Tabs -->
    <div class="border-b border-white/10 pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-black uppercase tracking-wider text-brand-primary">RUANG PENGGUNA</span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight mt-1">
                Watchlist & Riwayat Rating
            </h1>
            <p class="text-xs sm:text-sm text-white/50 mt-1">
                Kelola film yang ingin ditonton dan pantau histori rating yang melatih model Naive Bayes Anda.
            </p>
        </div>

        <!-- Tab Selector -->
        <div class="flex items-center bg-[#141414] border border-white/10 rounded-2xl p-1 text-xs font-bold">
            <a
                href="{{ route('cinematch.watchlist', ['tab' => 'watchlist']) }}"
                class="px-5 py-2.5 rounded-xl transition-all {{ $activeTab === 'watchlist' ? 'bg-brand-primary text-white shadow-lg shadow-brand-primary/30' : 'text-white/60 hover:text-white' }}"
            >
                Watchlist ({{ count($watchlistMovies) }})
            </a>
            <a
                href="{{ route('cinematch.watchlist', ['tab' => 'ratings']) }}"
                class="px-5 py-2.5 rounded-xl transition-all {{ $activeTab === 'ratings' ? 'bg-brand-primary text-white shadow-lg shadow-brand-primary/30' : 'text-white/60 hover:text-white' }}"
            >
                Riwayat Rating ({{ $userRatings->total() }})
            </a>
        </div>
    </div>

    <!-- TAB 1: WATCHLIST -->
    @if($activeTab === 'watchlist')
        @if(count($watchlistMovies) === 0)
            <div class="py-24 text-center space-y-3 bg-[#121212] rounded-3xl border border-white/5">
                <i data-lucide="bookmark" class="w-12 h-12 text-white/20 mx-auto"></i>
                <h3 class="text-lg font-bold text-white/70">Watchlist Anda masih kosong</h3>
                <p class="text-xs text-white/40">Jelajahi film di beranda dan klik tombol "+ Watchlist" untuk menyimpan film favorit Anda.</p>
                <div class="pt-3">
                    <a href="{{ route('cinematch.movies') }}" class="px-5 py-2.5 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-bold rounded-xl transition-all inline-block">
                        Jelajahi Katalog Film
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 sm:gap-6">
                @foreach($watchlistMovies as $wm)
                    @include('components.cinematch.movie-card', ['movie' => $wm, 'watchlistIds' => [$wm['id']]])
                @endforeach
            </div>
        @endif
    @endif

    <!-- TAB 2: RIWAYAT RATING -->
    @if($activeTab === 'ratings')
        <div class="space-y-6">
            <!-- Profile Threshold Banner -->
            <div class="bg-[#121212] border border-white/5 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-400/10 border border-amber-400/20 text-amber-400 flex items-center justify-center font-bold">
                        ★
                    </div>
                    <div>
                        <span class="text-white font-bold block">Rata-rata Rating Subjektif Anda ($\bar{r}_u$): <strong class="text-amber-400">{{ $profile['mean_rating'] }}</strong></span>
                        <span class="text-white/50 block">Rating $\ge {{ $profile['mean_rating'] }}$ diklasifikasikan sebagai <strong>Relevan ($C_1$)</strong>; di bawahnya sebagai <strong>Tidak Relevan ($C_0$)</strong>.</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 text-white/60">
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-bold">
                        C₁: {{ $profile['c1_count'] }} Film
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-rose-500/10 text-rose-400 border border-rose-500/20 font-bold">
                        C₀: {{ $profile['c0_count'] }} Film
                    </span>
                </div>
            </div>

            <!-- Table of Ratings -->
            <div class="bg-[#121212] border border-white/5 rounded-3xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-white/70">
                        <thead class="bg-[#181818] uppercase text-[10px] font-black text-white/40 border-b border-white/5">
                            <tr>
                                <th class="py-3.5 px-4">Film</th>
                                <th class="py-3.5 px-4">Genre</th>
                                <th class="py-3.5 px-4 text-center">Rating Anda</th>
                                <th class="py-3.5 px-4 text-center">Ternormalisasi ($r - \bar{r}$)</th>
                                <th class="py-3.5 px-4 text-center">Kelas Preferensi</th>
                                <th class="py-3.5 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            @foreach($userRatings as $r)
                                <tr class="hover:bg-white/5 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $r->image }}" alt="{{ $r->title }}" class="w-9 h-12 object-cover rounded-lg flex-shrink-0" />
                                            <div>
                                                <a href="{{ route('cinematch.show', $r->movieId) }}" class="text-white font-bold hover:text-brand-primary transition-colors line-clamp-1">
                                                    {{ $r->title }}
                                                </a>
                                                <span class="text-[10px] text-white/40">Tahun: {{ $r->year }} &bull; ID: #{{ $r->movieId }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach(array_slice($r->genres_list, 0, 2) as $g)
                                                <span class="px-2 py-0.5 rounded text-[10px] bg-white/5 text-white/60">{{ $g }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-bold text-amber-400 text-sm">
                                        ★ {{ number_format($r->rating, 1) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-mono text-xs {{ $r->norm_rating >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                        {{ $r->norm_rating >= 0 ? '+' : '' }}{{ number_format($r->norm_rating, 2) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $r->is_relevant ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' }}">
                                            {{ $r->is_relevant ? 'C₁ (Relevan)' : 'C₀ (Tidak Relevan)' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a
                                                href="{{ route('cinematch.show', $r->movieId) }}"
                                                class="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-white/70 hover:text-white transition-all text-xs"
                                                title="Lihat Detail Film"
                                            >
                                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-white/5 flex justify-center">
                    {{ $userRatings->links() }}
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
