@props([
    'movie',
    'showMatch' => false,
    'watchlistIds' => [],
])

@php
    $movieId = $movie['id'] ?? $movie['movieId'];
    $inWatchlist = in_array($movieId, $watchlistIds ?? []);
    $movieJson = json_encode([
        'id'               => $movieId,
        'movieId'          => $movieId,
        'title'            => $movie['title'] ?? '',
        'cleanTitle'       => $movie['cleanTitle'] ?? trim(explode('(', $movie['title'] ?? '')[0]),
        'genres'           => $movie['genres'] ?? [],
        'rating'           => $movie['rating'] ?? 3.5,
        'year'             => $movie['year'] ?? '',
        'duration'         => $movie['duration'] ?? '120m',
        'description'      => $movie['description'] ?? ("Film sinema pilihan dari katalog MovieLens dengan alur cerita menarik dan kombinasi genre " . implode(', ', array_slice($movie['genres'] ?? [], 0, 3)) . "."),
        'image'            => $movie['image'] ?? 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?q=80&w=400&auto=format&fit=crop',
        'match_percentage' => $movie['match_percentage'] ?? null,
        'predicted_rating' => $movie['predicted_rating'] ?? null,
        'posterior_c1'     => $movie['posterior_c1'] ?? null,
        'posterior_c0'     => $movie['posterior_c0'] ?? null,
        'is_relevant'      => $movie['is_relevant'] ?? null,
    ]);
@endphp

<div
    role="button"
    tabindex="0"
    onclick="openFilmModal(event, {{ $movieJson }})"
    class="group relative flex flex-col cursor-pointer select-none focus:outline-none"
    title="Klik untuk melihat Detail Film"
>
    <!-- Poster Container -->
    <div class="aspect-[2/3] w-full rounded-2xl overflow-hidden bg-[#141414] relative shadow-lg ring-1 ring-white/10 group-hover:ring-white/25 group-hover:shadow-2xl group-hover:-translate-y-1.5 transition-all duration-300">

        <!-- Image Poster -->
        <img
            src="{{ $movie['image'] ?? 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?q=80&w=400&auto=format&fit=crop' }}"
            alt="{{ $movie['title'] }}"
            onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?q=80&w=400&auto=format&fit=crop';"
            class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105"
            loading="lazy"
        />

        <!-- Top Badges -->
        <div class="absolute top-2.5 inset-x-2.5 flex items-center justify-between gap-1 z-10 pointer-events-none">
            <!-- Rating Badge -->
            <div class="flex items-center gap-1 bg-black/70 backdrop-blur-md px-2 py-0.5 rounded-md border border-white/10 text-[10px] font-bold text-amber-400">
                <i data-lucide="star" class="w-2.5 h-2.5 fill-amber-400 text-amber-400"></i>
                <span>{{ number_format((float)($movie['rating'] ?: 3.5), 1) }}</span>
            </div>

            <!-- Match Percentage Badge -->
            @if(isset($movie['posterior_c1']) || $showMatch)
                @php
                    $prob = $movie['paper_prob'] ?? $movie['posterior_c1'] ?? ($movie['match_percentage'] ? $movie['match_percentage']/100 : 0.85);
                    $pct = round($prob * 100);
                @endphp
                <div class="flex items-center gap-1 bg-brand-primary/90 backdrop-blur-md px-2 py-0.5 rounded-md text-[10px] font-bold text-white shadow-sm">
                    <span>{{ $pct }}%</span>
                </div>
            @endif
        </div>

        <!-- Hover Overlay -->
        <div class="absolute inset-0 bg-gradient-to-t from-black/95 via-black/45 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex flex-col justify-end p-3.5 text-left">
            <div class="flex items-center justify-between gap-2" onclick="event.stopPropagation();">
                <!-- Play / Lihat Detail -->
                <a
                    href="{{ route('cinematch.show', $movieId) }}"
                    class="w-8 h-8 rounded-full bg-white hover:bg-white/90 text-black flex items-center justify-center shadow-lg transition-transform hover:scale-105"
                    title="Lihat Detail Film"
                >
                    <i data-lucide="play" class="w-3.5 h-3.5 fill-black text-black ml-0.5"></i>
                </a>

                <div class="flex items-center gap-1.5">
                    <!-- Watchlist Toggle Form -->
                    <form action="{{ route('cinematch.watchlist.toggle', $movieId) }}" method="POST">
                        @csrf
                        <button
                            type="submit"
                            class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-md text-white flex items-center justify-center transition-all cursor-pointer"
                            title="{{ $inWatchlist ? 'Hapus dari Watchlist' : 'Tambah ke Watchlist' }}"
                        >
                            <i data-lucide="{{ $inWatchlist ? 'check' : 'plus' }}" class="w-3.5 h-3.5 {{ $inWatchlist ? 'text-emerald-400' : 'text-white' }}"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Genres on hover -->
            @if(!empty($movie['genres']))
                <p class="text-[10px] font-medium text-white/75 truncate mt-2.5">
                    {{ is_array($movie['genres']) ? implode(' · ', array_slice($movie['genres'], 0, 2)) : $movie['genres'] }}
                </p>
            @endif
        </div>
    </div>

    <!-- Title & Meta Under Poster -->
    <div class="mt-2.5 text-left space-y-0.5 px-0.5">
        <h4 class="text-xs sm:text-sm font-semibold text-white/95 group-hover:text-white transition-colors truncate" title="{{ $movie['title'] }}">
            {{ $movie['cleanTitle'] ?? $movie['title'] }}
        </h4>

        <div class="flex items-center justify-between text-[11px] text-white/45">
            <span>{{ $movie['year'] ?? 'N/A' }}</span>
            @if(isset($movie['paper_prob']))
                <span class="text-white/60 font-mono text-[10px]">
                    {{ number_format($movie['paper_prob'], 3) }}
                </span>
            @elseif(!empty($movie['genres']))
                <span class="truncate max-w-[95px]">
                    {{ is_array($movie['genres']) ? ($movie['genres'][0] ?? '') : $movie['genres'] }}
                </span>
            @endif
        </div>
    </div>
</div>
