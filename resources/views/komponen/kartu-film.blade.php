@props(['movie'])

@php
    $movieId = $movie['id'] ?? $movie['movieId'] ?? null;
    $movieJson = json_encode([
        'id'               => $movieId,
        'movieId'          => $movieId,
        'title'            => $movie['title'] ?? '',
        'cleanTitle'       => $movie['cleanTitle'] ?? trim(explode('(', $movie['title'] ?? '')[0]),
        'genres'           => $movie['genres'] ?? [],
        'rating'           => $movie['rating'] ?? $movie['actual_rating'] ?? null,
        'year'             => $movie['year'] ?? '',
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
    class="group relative bg-bg-card rounded-2xl overflow-hidden shadow-md hover:shadow-[0_20px_40px_-15px_rgba(0,176,255,0.3)] transition-all duration-300 border border-white/5 hover:border-brand-primary/40 reveal-card hover:scale-[1.03] hover:-translate-y-1 block cursor-pointer select-none"
    title="Klik film untuk melihat Evaluasi Sistem & Perhitungan Naive Bayes"
>
    <!-- Image Container -->
    <div class="aspect-[2/3] relative overflow-hidden rounded-xl">
        <img
            src="{{ $movie['image'] ?? 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?q=80&w=400&auto=format&fit=crop' }}"
            alt="{{ $movie['title'] }}"
            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
            loading="lazy"
        />

        <!-- Hover Overlay -->
        <div class="absolute inset-0 bg-black/75 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center p-3 text-center">
            <div class="flex flex-col items-center gap-2 w-full">
                <!-- Icon Evaluasi & Hitung -->
                <div class="bg-gradient-to-r from-amber-500 to-orange-500 p-3 rounded-full shadow-lg shadow-orange-500/40 scale-0 group-hover:scale-100 transition-transform duration-300">
                    <span class="text-xl">📊</span>
                </div>
                
                <span class="text-[10px] font-black uppercase tracking-wider text-white bg-white/10 backdrop-blur-md px-2.5 py-1 rounded-full border border-white/20">
                    Klik: Evaluasi & Hitung
                </span>

                <div class="flex items-center gap-1.5 mt-1" onclick="event.stopPropagation();">
                    @if(isset($movieId))
                        <a href="{{ route('watch', $movieId) }}" class="text-[9px] font-bold text-cyan-300 hover:text-white bg-black/80 hover:bg-black px-2 py-1 rounded-lg border border-cyan-500/30 transition-colors" title="Tonton Film">
                            ▶ Tonton
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Match Score Badge (jika hasil rekomendasi Naive Bayes) -->
        @if(isset($movie['match_percentage']))
            <div class="absolute top-2.5 right-2.5 flex items-center gap-1 bg-brand-primary/95 backdrop-blur-md px-2 py-0.5 rounded-xl shadow-lg border border-brand-primary/50">
                <i data-lucide="sparkles" class="w-3 h-3 text-white"></i>
                <span class="text-[10px] font-black text-white">{{ $movie['match_percentage'] }}%</span>
            </div>
        @elseif(!empty($movie['video']))
            <!-- Video indicator badge -->
            <div class="absolute top-2.5 right-2.5 bg-brand-primary/90 backdrop-blur-sm p-1 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity">
                <i data-lucide="video" class="w-3 h-3 text-white"></i>
            </div>
        @endif

        <!-- Rating Badge -->
        <div class="absolute top-2.5 left-2.5 flex items-center gap-1 bg-black/60 backdrop-blur-md px-2 py-1 rounded-xl border border-white/10">
            <i data-lucide="star" class="w-3 h-3 fill-amber-400 text-amber-400"></i>
            <span class="text-[10px] font-bold text-white">{{ $movie['rating'] ?: 'N/A' }}</span>
        </div>

        <!-- Title & Genre Bar at bottom -->
        <div class="absolute bottom-0 inset-x-0 p-3 bg-gradient-to-t from-[#0f1922] via-[#0f1922]/90 to-transparent">
            <h3 class="text-xs font-bold text-white truncate" title="{{ $movie['title'] }}">{{ $movie['title'] }}</h3>
            @if(!empty($movie['genres']))
                <p class="text-[10px] text-brand-primary/90 truncate mt-0.5">
                    {{ is_array($movie['genres']) ? implode(', ', array_slice($movie['genres'], 0, 2)) : $movie['genres'] }}
                </p>
            @endif
        </div>
    </div>
</div>
