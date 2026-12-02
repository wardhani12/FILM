@extends('kerangka.app')

@section('title', 'MOVIX - Dasbor Rekomendasi Film Content-Based Filtering Naive Bayes')

@section('content')
<div class="min-h-screen bg-[#0e171f] text-slate-100 pt-20 pb-16">
    <div class="container mx-auto px-4 md:px-6 space-y-8 max-w-7xl">

        <!-- 1. Executive Top Header & Persona Switcher -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#152330]/90 via-[#121c27]/95 to-[#0e171f] border border-cyan-500/20 p-6 md:p-8 shadow-2xl backdrop-blur-xl">
            <!-- Ambient Glow Effect -->
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-blue-600/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3 max-w-3xl">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold tracking-wide bg-cyan-500/15 text-cyan-400 border border-cyan-500/30 shadow-sm shadow-cyan-500/20">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                            Algoritma Naive Bayes Multi-Hot Bernoulli
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-800/80 text-slate-300 border border-slate-700/60">
                            <i data-lucide="database" class="w-3 h-3 text-cyan-400"></i>
                            Dataset Penelitian User 1 (232 Film &bull; 232 Rating)
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Mesin Rekomendasi Aktif
                        </span>
                    </div>

                    <h1 class="text-2xl md:text-4xl font-extrabold text-white tracking-tight flex items-center gap-3">
                        Dasbor Rekomendasi Film Personal
                    </h1>

                    <p class="text-sm md:text-base text-slate-300/80 leading-relaxed">
                        Sistem memprediksi kesesuaian film kandidat yang belum pernah Anda tonton secara probabilistik menggunakan <strong>Teorema Naive Bayes</strong>, <strong>User-Specific Mean-Centering</strong>, dan <strong>Pemulusan Laplace</strong> sesuai naskah publikasi ilmiah Jurnal RABIT.
                    </p>
                </div>

                <!-- Tester Persona Switcher (User 1 - 50) -->
                <div class="bg-slate-900/80 border border-slate-700/60 rounded-2xl p-4 shadow-xl backdrop-blur-md flex-shrink-0 w-full sm:w-auto">
                    <div class="flex items-center justify-between gap-3 mb-2 pb-2 border-b border-slate-800">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-cyan-500 to-blue-600 text-white font-black text-xs flex items-center justify-center shadow-md shadow-cyan-500/30">
                                U{{ $userId }}
                            </div>
                            <div>
                                <span class="text-xs font-bold text-white block">{{ $currentUser->name ?? 'User ' . $userId }}</span>
                                <span class="text-[10px] text-slate-400 block">ID: #{{ $userId }} ({{ (int)$userId === 1 ? 'Benchmark Paper' : 'Subjek Uji' }})</span>
                            </div>
                        </div>
                        <span class="w-2 h-2 rounded-full bg-emerald-400 ring-4 ring-emerald-400/20" title="Aktif"></span>
                    </div>

                    <label for="user-switcher" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">
                        Ganti Pengguna Uji (User 1 - 50):
                    </label>
                    <select
                        id="user-switcher"
                        onchange="window.location.href = this.value;"
                        class="w-full bg-slate-950/90 border border-slate-700/80 rounded-xl px-3 py-2 text-xs font-semibold text-white focus:outline-none focus:ring-2 focus:ring-cyan-500/50 cursor-pointer transition-all"
                    >
                        @foreach($availableUsers as $u)
                            <option value="{{ route('rekomendasi.ganti-user', $u->id) }}" {{ (int)$userId === (int)$u->id ? 'selected' : '' }}>
                                Pengguna #{{ $u->id }} {{ (int)$u->id === 1 ? '— User 1 (Benchmark Paper, 232 rating)' : '— ' . $u->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400/80 mt-1.5 flex items-center gap-1">
                        <i data-lucide="info" class="w-3 h-3 text-cyan-400 flex-shrink-0"></i>
                        <span>Pilih profil lain untuk membuktikan rekomendasi beradaptasi real-time.</span>
                    </p>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-cyan-500/10 border border-cyan-500/30 text-cyan-300 px-4 py-3 rounded-2xl flex items-center gap-3 shadow-lg">
                <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0 text-cyan-400"></i>
                <span class="text-xs md:text-sm font-semibold">{{ session('success') }}</span>
            </div>
        @endif

        <!-- 2. Executive KPI Metrics Grid (With Informative Captions Underneath) -->
        @if($profile && $profile['has_ratings'])
            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <i data-lucide="bar-chart-3" class="w-3.5 h-3.5 text-cyan-400"></i>
                        Ringkasan Profil Preferensi Pengguna
                    </h2>
                    <span class="text-[11px] text-slate-400">Diperbarui dari transaksi rating MovieLens</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- KPI 1: Mean Rating (Ambang Batas) -->
                    <div class="bg-gradient-to-b from-[#162534] to-[#121e2a] border border-slate-700/60 rounded-2xl p-5 shadow-lg relative overflow-hidden flex flex-col justify-between hover:border-cyan-500/40 transition-all duration-300">
                        <div>
                            <div class="flex items-center justify-between text-slate-400 mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider">Rerata Subjektif ($\bar{r}_u$)</span>
                                <div class="w-7 h-7 rounded-lg bg-cyan-500/15 text-cyan-400 flex items-center justify-center">
                                    <i data-lucide="gauge" class="w-4 h-4"></i>
                                </div>
                            </div>
                            <div class="flex items-baseline gap-2">
                                <span class="text-3xl font-black text-white tracking-tight">{{ $profile['mean_rating'] }}</span>
                                <span class="text-xs text-slate-400 font-semibold">/ 5.0 Skala</span>
                            </div>
                            <div class="mt-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">
                                Ambang Batas Biner Personal
                            </div>
                        </div>

                        <!-- Keterangan Kecil di Bawahnya -->
                        <div class="pt-3 mt-3 border-t border-slate-700/50">
                            <p class="text-[11px] text-slate-400 leading-snug">
                                <strong class="text-slate-300 font-medium">Keterangan:</strong> Rating $\ge {{ $profile['mean_rating'] }}$ diklasifikasikan sebagai <span class="text-emerald-400 font-semibold">C₁ (Relevan/Disukai)</span>, sedangkan $< {{ $profile['mean_rating'] }}$ menjadi <span class="text-rose-400 font-semibold">C₀ (Tidak Relevan)</span>.
                            </p>
                        </div>
                    </div>

                    <!-- KPI 2: Total Riwayat Rating (Data Latih) -->
                    <div class="bg-gradient-to-b from-[#162534] to-[#121e2a] border border-slate-700/60 rounded-2xl p-5 shadow-lg relative overflow-hidden flex flex-col justify-between hover:border-cyan-500/40 transition-all duration-300">
                        <div>
                            <div class="flex items-center justify-between text-slate-400 mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider">Riwayat Data Latih</span>
                                <div class="w-7 h-7 rounded-lg bg-blue-500/15 text-blue-400 flex items-center justify-center">
                                    <i data-lucide="history" class="w-4 h-4"></i>
                                </div>
                            </div>
                            <div class="flex items-baseline gap-2">
                                <span class="text-3xl font-black text-white tracking-tight">{{ $profile['total_ratings'] }}</span>
                                <span class="text-xs text-slate-400 font-semibold">Film Ternilai</span>
                            </div>
                            <div class="mt-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-500/15 text-blue-300 border border-blue-500/30">
                                Sampel Transaksi Pengguna
                            </div>
                        </div>

                        <!-- Keterangan Kecil di Bawahnya -->
                        <div class="pt-3 mt-3 border-t border-slate-700/50">
                            <p class="text-[11px] text-slate-400 leading-snug">
                                <strong class="text-slate-300 font-medium">Keterangan:</strong> Jumlah observasi historis pengguna untuk menghitung parameter frekuensi genre $n_{k,j}$ pada kelas $C_1$ dan $C_0$.
                            </p>
                        </div>
                    </div>

                    <!-- KPI 3: Distribusi Prior Kelas C1 & C0 -->
                    <div class="bg-gradient-to-b from-[#162534] to-[#121e2a] border border-slate-700/60 rounded-2xl p-5 shadow-lg relative overflow-hidden flex flex-col justify-between hover:border-cyan-500/40 transition-all duration-300">
                        <div>
                            <div class="flex items-center justify-between text-slate-400 mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider">Distribusi Prior $P(C_k)$</span>
                                <div class="w-7 h-7 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center">
                                    <i data-lucide="pie-chart" class="w-4 h-4"></i>
                                </div>
                            </div>
                            <div class="flex items-baseline justify-between">
                                <div class="flex items-baseline gap-1">
                                    <span class="text-2xl font-black text-emerald-400">{{ round($profile['prior_c1'] * 100, 1) }}%</span>
                                    <span class="text-[11px] font-bold text-emerald-400/80">C₁ ({{ $profile['c1_count'] }})</span>
                                </div>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-xl font-black text-rose-400">{{ round($profile['prior_c0'] * 100, 1) }}%</span>
                                    <span class="text-[11px] font-bold text-rose-400/80">C₀ ({{ $profile['c0_count'] }})</span>
                                </div>
                            </div>

                            <!-- Mini Two-Tone Progress Bar -->
                            <div class="w-full bg-rose-500/30 h-2 rounded-full overflow-hidden mt-3 flex">
                                <div class="bg-emerald-400 h-full transition-all duration-500" style="width: {{ $profile['prior_c1'] * 100 }}%"></div>
                            </div>
                        </div>

                        <!-- Keterangan Kecil di Bawahnya -->
                        <div class="pt-3 mt-3 border-t border-slate-700/50">
                            <p class="text-[11px] text-slate-400 leading-snug">
                                <strong class="text-slate-300 font-medium">Keterangan:</strong> $P(C_1) = {{ $profile['prior_c1'] }}$ adalah peluang apriori umum menyukai film; $P(C_0) = {{ $profile['prior_c0'] }}$ adalah peluang tidak menyukai.
                            </p>
                        </div>
                    </div>

                    <!-- KPI 4: Top Liked Genres (Afinitas Fitur) -->
                    <div class="bg-gradient-to-b from-[#162534] to-[#121e2a] border border-slate-700/60 rounded-2xl p-5 shadow-lg relative overflow-hidden flex flex-col justify-between hover:border-cyan-500/40 transition-all duration-300">
                        <div>
                            <div class="flex items-center justify-between text-slate-400 mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider">Afinitas Genre Dominan</span>
                                <div class="w-7 h-7 rounded-lg bg-purple-500/15 text-purple-400 flex items-center justify-center">
                                    <i data-lucide="flame" class="w-4 h-4"></i>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1.5 mt-1">
                                @foreach(array_slice($profile['top_genres'], 0, 4) as $tg)
                                    @php
                                        $ratio = $profile['genre_stats'][$tg]['ratio'] ?? 1.0;
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                        {{ $tg }}
                                        <span class="text-[9px] text-purple-400/80">({{ round($ratio, 1) }}x)</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <!-- Keterangan Kecil di Bawahnya -->
                        <div class="pt-3 mt-3 border-t border-slate-700/50">
                            <p class="text-[11px] text-slate-400 leading-snug">
                                <strong class="text-slate-300 font-medium">Keterangan:</strong> Genre dengan rasio relevansi likelihood $\frac{P(x_j=1|C_1)}{P(x_j=1|C_0)}$ tertinggi pada preferensi pengguna.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Mode Switcher: Mode Produksi (Katalog Baru) vs Mode Naskah Paper (Data Uji Fold 1 Tabel 6) -->
        <div class="bg-gradient-to-r from-[#14212e] via-[#162534] to-[#14212e] border border-slate-700/80 p-3.5 rounded-2xl flex flex-col md:flex-row items-center justify-between gap-3 shadow-lg">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center font-bold">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                </div>
                <div>
                    <span class="text-xs font-bold text-white block">Pilihan Mode Tampilan Rekomendasi:</span>
                    <span class="text-[11px] text-slate-400">Beralih antara rekomendasi katalog film baru vs simulasi data uji naskah paper</span>
                </div>
            </div>

            <div class="inline-flex p-1 bg-slate-950/90 rounded-xl border border-slate-800 flex-shrink-0">
                <a href="{{ route('rekomendasi.index', ['userId' => $userId, 'mode' => 'unwatched']) }}"
                   class="px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 {{ $mode !== 'paper_fold1' ? 'bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-md shadow-cyan-500/30' : 'text-slate-400 hover:text-white' }}">
                    <i data-lucide="compass" class="w-3.5 h-3.5"></i>
                    <span>Katalog User 1 (232 Film)</span>
                </a>
                <a href="{{ route('rekomendasi.index', ['userId' => $userId, 'mode' => 'paper_fold1']) }}"
                   class="px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 {{ $mode === 'paper_fold1' ? 'bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-md shadow-cyan-500/30' : 'text-slate-400 hover:text-white' }}">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                    <span>Data Uji Paper (Tabel 3 - Fold 1)</span>
                </a>
            </div>
        </div>

        @if($mode === 'paper_fold1')
            <div class="bg-cyan-500/10 border border-cyan-500/40 rounded-2xl p-4 flex items-start gap-3 shadow-lg">
                <i data-lucide="info" class="w-5 h-5 text-cyan-400 flex-shrink-0 mt-0.5"></i>
                <div class="space-y-1 text-xs">
                    <h4 class="font-extrabold text-cyan-300 text-sm">Menampilkan Contoh Hasil Ranking Pada Fold Uji Pertama (Tabel 3 Naskah Jurnal RABIT Vol. 11 No. 1)</h4>
                    <p class="text-slate-300 leading-relaxed">
                        Film-film di bawah ini (<em>The Rescuers, Kiss the Girls, Wild Things, Labyrinth, Swingers, Ed Wood, That Thing You Do!, The Thin Red Line</em>) adalah contoh hasil pemeringkatan pada fold uji pertama (repetisi 1, 24 film uji, 12 relevan) sesuai Tabel 3 paper ilmiah. Di sini Anda dapat memverifikasi probabilitas posterior $P(\text{Relevan} \mid \mathbf{A})$, estimasi $\hat{r}$ (Persamaan 6), rating aktual, dan status relevansi.
                    </p>
                </div>
            </div>
        @endif

        <!-- 3. Filter Toolbar & Search Bar -->
        <div class="bg-[#14212e]/90 border border-slate-700/70 p-4 md:p-5 rounded-2xl shadow-xl backdrop-blur-md flex flex-col lg:flex-row items-center justify-between gap-4">
            <!-- Genre Filter Pills -->
            <div class="flex items-center gap-2 overflow-x-auto w-full lg:w-auto pb-2 lg:pb-0 scrollbar-thin">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider mr-1 flex-shrink-0 flex items-center gap-1">
                    <i data-lucide="filter" class="w-3.5 h-3.5 text-cyan-400"></i>
                    Genre:
                </span>
                <a href="{{ route('rekomendasi.index', ['userId' => $userId, 'mode' => $mode, 'q' => $searchQuery]) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all flex-shrink-0 {{ empty($selectedGenre) || $selectedGenre === 'all' ? 'bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-md shadow-cyan-500/30' : 'bg-slate-800/80 text-slate-300 hover:bg-slate-700/80 border border-slate-700/60' }}">
                    Semua Katalog
                </a>
                @foreach($allGenres as $g)
                    <a href="{{ route('rekomendasi.index', ['userId' => $userId, 'mode' => $mode, 'genre' => $g, 'q' => $searchQuery]) }}"
                       class="px-3 py-1.5 rounded-full text-xs font-semibold transition-all flex-shrink-0 {{ $selectedGenre === $g ? 'bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-md shadow-cyan-500/30 font-bold' : 'bg-slate-800/80 text-slate-300 hover:bg-slate-700/80 border border-slate-700/60' }}">
                        {{ $g }}
                    </a>
                @endforeach
            </div>

            <!-- Search Bar -->
            <form action="{{ route('rekomendasi.index') }}" method="GET" class="w-full lg:w-80 flex-shrink-0">
                <input type="hidden" name="userId" value="{{ $userId }}">
                <input type="hidden" name="mode" value="{{ $mode }}">
                @if($selectedGenre)
                    <input type="hidden" name="genre" value="{{ $selectedGenre }}">
                @endif
                <div class="relative">
                    <input
                        type="text"
                        name="q"
                        value="{{ $searchQuery }}"
                        placeholder="Cari judul film rekomendasi..."
                        class="w-full bg-slate-950/80 border border-slate-700/80 rounded-xl py-2.5 pl-9 pr-8 text-xs text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-cyan-500/50 transition-all"
                    >
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    @if(!empty($searchQuery))
                        <a href="{{ route('rekomendasi.index', ['userId' => $userId, 'genre' => $selectedGenre]) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white" title="Hapus pencarian">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 4. Movie Recommendations Grid Section -->
        <div>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
                <div>
                    <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2.5">
                        <span class="w-2.5 h-6 rounded-full bg-gradient-to-b from-cyan-400 to-blue-600"></span>
                        Top Rekomendasi Film Terpilih
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Daftar disusun berdasarkan urutan probabilitas posterior $P(C_1 \mid \mathbf{x})$ tertinggi dari {{ number_format($totalCandidates) }} film kandidat belum ditonton.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('rekomendasi.preferensi', ['userId' => $userId]) }}" class="px-3.5 py-1.5 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 text-xs font-bold text-slate-200 border border-slate-700/60 flex items-center gap-1.5 transition-all">
                        <i data-lucide="sliders" class="w-3.5 h-3.5 text-cyan-400"></i>
                        <span>Kelola Histori Rating</span>
                    </a>
                </div>
            </div>

            @if($recommendations->isEmpty())
                <div class="bg-[#14212e]/90 border border-slate-700/70 rounded-3xl p-16 text-center space-y-4">
                    <div class="w-16 h-16 rounded-2xl bg-slate-800 text-slate-500 flex items-center justify-center mx-auto">
                        <i data-lucide="film" class="w-8 h-8"></i>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-lg font-bold text-white">Tidak Ada Rekomendasi yang Cocok</h3>
                        <p class="text-xs text-slate-400 max-w-md mx-auto">
                            Tidak ditemukan film yang sesuai dengan filter atau kata kunci "{{ $searchQuery }}". Silakan reset pencarian atau pilih genre lain.
                        </p>
                    </div>
                    <a href="{{ route('rekomendasi.index', ['userId' => $userId]) }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-cyan-500 to-blue-600 text-white text-xs font-bold rounded-xl shadow-lg shadow-cyan-500/25 hover:shadow-cyan-500/40 transition-all">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        Reset Filter
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach($recommendations as $index => $movie)
                        <div
                            onclick="openFilmModal(event, {{ json_encode($movie) }})"
                            class="bg-gradient-to-b from-[#162534] to-[#111c27] border border-slate-700/60 hover:border-cyan-500/50 rounded-2xl overflow-hidden shadow-xl transition-all duration-300 hover:-translate-y-1.5 hover:shadow-2xl hover:shadow-cyan-500/10 flex flex-col justify-between group cursor-pointer"
                            title="Klik untuk melihat Detail Film"
                        >
                            
                            <!-- Poster & Overlay Badges -->
                            <div class="relative aspect-[16/10] overflow-hidden bg-slate-950">
                                <img
                                    src="{{ $movie['image'] }}"
                                    alt="{{ $movie['title'] }}"
                                    class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105"
                                    loading="lazy"
                                />
                                <div class="absolute inset-0 bg-gradient-to-t from-[#162534] via-[#162534]/30 to-transparent"></div>

                                <!-- Rank Badge -->
                                <div class="absolute top-3 left-3 px-2.5 py-1 rounded-xl bg-slate-950/80 backdrop-blur-md border border-white/20 text-white font-black text-xs shadow-lg flex items-center gap-1">
                                    <span class="text-cyan-400">#</span>{{ $index + 1 }}
                                </div>

                                <!-- Match % Posterior Pill -->
                                <div class="absolute top-3 right-3 px-3 py-1 rounded-xl bg-cyan-500/95 backdrop-blur-md text-white font-black text-xs shadow-lg shadow-cyan-500/30 flex items-center gap-1.5 border border-cyan-400/40">
                                    <i data-lucide="sparkles" class="w-3.5 h-3.5 fill-white"></i>
                                    <span>{{ $movie['match_percentage'] }}% Match</span>
                                </div>

                                <!-- Bottom Overlay: Year & Predicted Rating -->
                                <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-xs font-bold text-white">
                                    <span class="bg-slate-900/80 backdrop-blur-md px-2.5 py-0.5 rounded-lg border border-white/10 text-[11px] text-slate-300">
                                        {{ $movie['year'] ?? 'N/A' }}
                                    </span>
                                    <span class="bg-emerald-500/20 backdrop-blur-md text-emerald-300 border border-emerald-500/40 px-2.5 py-0.5 rounded-lg text-[11px] flex items-center gap-1 font-extrabold">
                                        <i data-lucide="star" class="w-3 h-3 fill-emerald-400 text-emerald-400"></i>
                                        Est. {{ $movie['predicted_rating'] }}/5.0
                                    </span>
                                </div>
                            </div>

                            <!-- Card Body -->
                            <div class="p-4 flex-1 flex flex-col justify-between space-y-3.5">
                                <div>
                                    <h3 class="font-bold text-white text-base leading-snug line-clamp-1 group-hover:text-cyan-400 transition-colors" title="{{ $movie['title'] }}">
                                        {{ $movie['title'] }}
                                    </h3>

                                    <!-- Genres Pills -->
                                    <div class="flex flex-wrap gap-1 mt-2">
                                        @foreach(array_slice($movie['genres'], 0, 3) as $g)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-800/80 text-slate-300 border border-slate-700/60">
                                                {{ $g }}
                                            </span>
                                        @endforeach
                                        @if(count($movie['genres']) > 3)
                                            <span class="px-1.5 py-0.5 rounded-md text-[9px] font-semibold bg-slate-800 text-slate-400">
                                                +{{ count($movie['genres']) - 3 }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Micro Math Summary with Small Explanation Underneath -->
                                <div class="bg-slate-950/70 border border-slate-800 rounded-xl p-2.5 space-y-1.5">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-400 font-mono">P(C₁ | x): <strong class="text-cyan-400 font-bold">{{ $movie['posterior_c1'] }}</strong></span>
                                        <span class="text-slate-400 font-mono">P(C₀ | x): <strong class="text-rose-400 font-bold">{{ $movie['posterior_c0'] ?? round(1 - $movie['posterior_c1'], 4) }}</strong></span>
                                    </div>

                                    <!-- Keterangan Kecil di Bawahnya -->
                                    <p class="text-[10px] text-slate-400 leading-tight pt-1 border-t border-slate-800/80">
                                        <span class="text-slate-300 font-medium">ℹ Prediksi:</span> Tergolong <strong class="{{ $movie['is_relevant'] ? 'text-emerald-400' : 'text-rose-400' }}">{{ $movie['is_relevant'] ? 'Relevan (C₁)' : 'Kurang Relevan' }}</strong> karena peluang posterior Bayes $> 0.5$.
                                    </p>
                                </div>

                                <!-- Action Buttons -->
                                <div class="pt-2 flex items-center gap-2" onclick="event.stopPropagation();">
                                    <a
                                        href="{{ route('cinematch.show', $movie['movieId']) }}"
                                        class="flex-1 py-2 px-3 rounded-xl bg-white/10 hover:bg-white/15 text-white text-xs font-bold transition-all flex items-center justify-center gap-1.5"
                                    >
                                        <span>Detail Film</span>
                                    </a>

                                    <!-- Watch Link -->
                                    <a
                                        href="{{ route('watch', $movie['movieId']) }}"
                                        class="p-2 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white shadow-md shadow-cyan-500/20 transition-all"
                                        title="Tonton Film"
                                    >
                                        <i data-lucide="play" class="w-4 h-4 fill-white"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</div>

<!-- 5. Executive Calculation Inspection Modal (Instant XAI on Dashboard) -->
<div id="math-modal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
    <div class="bg-gradient-to-br from-[#162534] via-[#121e2a] to-[#0e171f] border border-cyan-500/30 w-full max-w-2xl rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-slate-700/60 flex items-center justify-between bg-slate-900/60">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center">
                    <i data-lucide="calculator" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 class="text-sm font-black text-white uppercase tracking-wider">Transparansi Matematis Algoritma</h3>
                    <p class="text-[11px] text-slate-400">Pembuktian langkah demi langkah Teorema Bayes</p>
                </div>
            </div>
            <button onclick="closeMathModal()" class="w-8 h-8 rounded-full bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center transition-colors">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Modal Body (Scrollable) -->
        <div class="p-6 overflow-y-auto space-y-6 text-xs text-slate-200">
            <!-- Movie Banner in Modal -->
            <div class="flex items-center gap-4 bg-slate-950/70 border border-slate-800 rounded-2xl p-4">
                <img id="modal-movie-img" src="" alt="Poster" class="w-14 h-20 rounded-xl object-cover border border-slate-700/60 flex-shrink-0" />
                <div class="space-y-1 flex-1">
                    <div class="flex items-center gap-2">
                        <span id="modal-movie-id" class="px-2 py-0.5 rounded text-[10px] font-mono bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">ID: 0</span>
                        <span id="modal-movie-year" class="text-[11px] text-slate-400">Tahun: 0</span>
                    </div>
                    <h4 id="modal-movie-title" class="text-base font-black text-white leading-tight">Judul Film</h4>
                    <div id="modal-movie-genres" class="flex flex-wrap gap-1 pt-1"></div>
                </div>
                <div class="text-right flex-shrink-0 bg-[#162534] border border-cyan-500/30 rounded-xl p-3">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Posterior Match</span>
                    <span id="modal-match-percent" class="text-2xl font-black text-cyan-400 block">0%</span>
                    <span id="modal-pred-rating" class="text-xs font-bold text-emerald-400 block">★ 0 / 5.0</span>
                </div>
            </div>

            <!-- Step 1: Mean-Centering & Prior -->
            <div class="bg-slate-900/70 border border-slate-800 rounded-2xl p-4 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-md bg-cyan-500 text-white font-black text-[10px] flex items-center justify-center">1</span>
                    <h5 class="font-bold text-white text-xs uppercase tracking-wider">Tahap 1: Mean-Centering & Probabilitas Prior</h5>
                </div>
                <div class="grid grid-cols-3 gap-2 pt-1 font-mono text-[11px] text-center">
                    <div class="bg-slate-950 p-2.5 rounded-xl border border-slate-800">
                        <span class="text-[10px] text-slate-400 block font-sans">Rerata Personal ($\bar{r}_u$)</span>
                        <strong id="modal-mean-rating" class="text-white text-sm">0.0</strong>
                    </div>
                    <div class="bg-slate-950 p-2.5 rounded-xl border border-slate-800">
                        <span class="text-[10px] text-emerald-400 block font-sans">Prior $P(C_1)$</span>
                        <strong id="modal-prior-c1" class="text-emerald-400 text-sm">0.0</strong>
                    </div>
                    <div class="bg-slate-950 p-2.5 rounded-xl border border-slate-800">
                        <span class="text-[10px] text-rose-400 block font-sans">Prior $P(C_0)$</span>
                        <strong id="modal-prior-c0" class="text-rose-400 text-sm">0.0</strong>
                    </div>
                </div>
                <!-- Keterangan Kecil di Bawahnya -->
                <p class="text-[11px] text-slate-400 leading-snug pt-2 border-t border-slate-800">
                    <span class="text-slate-300 font-semibold">ℹ Keterangan Perhitungan:</span> Ambang batas $\bar{r}_u$ digunakan untuk membagi riwayat rating pengguna menjadi kelas relevan $C_1$ ($r \ge \bar{r}_u$) dan tidak relevan $C_0$ ($r < \bar{r}_u$).
                </p>
            </div>

            <!-- Step 2: Laplace Likelihood & Multi-Hot Genre Vector -->
            <div class="bg-slate-900/70 border border-slate-800 rounded-2xl p-4 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-md bg-cyan-500 text-white font-black text-[10px] flex items-center justify-center">2</span>
                    <h5 class="font-bold text-white text-xs uppercase tracking-wider">Tahap 2: Binarisasi Vektor & Likelihood Laplace</h5>
                </div>
                <p class="text-[11px] text-slate-400">
                    Formula Pemulusan Laplace: $P(x_j = 1 \mid C_k) = \frac{n_{k,j} + 1}{|C_k| + 2}$. Mencegah nilai peluang 0 pada genre langka.
                </p>
                <div id="modal-genre-breakdown" class="space-y-1.5 pt-2">
                    <!-- Dynamic Rows populated by JS -->
                </div>
                <!-- Keterangan Kecil di Bawahnya -->
                <p class="text-[11px] text-slate-400 leading-snug pt-2 border-t border-slate-800">
                    <span class="text-slate-300 font-semibold">ℹ Keterangan Perhitungan:</span> Genre dengan rasio $> 1.0$ memberikan kontribusi positif yang meningkatkan probabilitas film diklasifikasikan sebagai relevan ($C_1$).
                </p>
            </div>

            <!-- Step 3: Posterior Normalization & Prediction -->
            <div class="bg-slate-900/70 border border-slate-800 rounded-2xl p-4 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-md bg-cyan-500 text-white font-black text-[10px] flex items-center justify-center">3</span>
                    <h5 class="font-bold text-white text-xs uppercase tracking-wider">Tahap 3: Posterior Bayes & Estimasi Rating Prediksi</h5>
                </div>
                <div class="bg-slate-950 p-3 rounded-xl border border-slate-800 space-y-1 font-mono text-[11px]">
                    <div class="flex justify-between text-slate-300">
                        <span>$\ln P(C_1 \mid \mathbf{x}) = \ln P(C_1) + \sum \ln P(x_j \mid C_1)$:</span>
                        <strong id="modal-log-c1" class="text-cyan-400">0.0</strong>
                    </div>
                    <div class="flex justify-between text-slate-300">
                        <span>$\ln P(C_0 \mid \mathbf{x}) = \ln P(C_0) + \sum \ln P(x_j \mid C_0)$:</span>
                        <strong id="modal-log-c0" class="text-rose-400">0.0</strong>
                    </div>
                    <div class="pt-2 border-t border-slate-800 flex justify-between font-bold text-white">
                        <span>Peluang Posterior Ternormalisasi $P(C_1 \mid \mathbf{x})$:</span>
                        <span id="modal-post-final" class="text-cyan-300">0.0 (0%)</span>
                    </div>
                </div>

                <!-- Rating Formula -->
                <div class="bg-slate-950 p-3 rounded-xl border border-slate-800 space-y-1 font-mono text-[11px]">
                    <div class="text-slate-300">
                        $$\hat{r} = \bar{r}_u + (P(C_1 \mid \mathbf{x}) - 0.5) \times 2.0$$
                    </div>
                    <div class="text-emerald-400 font-bold pt-1">
                        $\hat{r} = $ <span id="modal-rating-calc">0.0</span>
                    </div>
                </div>

                <!-- Keterangan Kecil di Bawahnya -->
                <p class="text-[11px] text-slate-400 leading-snug pt-2 border-t border-slate-800">
                    <span class="text-slate-300 font-semibold">ℹ Keterangan Perhitungan:</span> Fungsi sigmoid/softmax digunakan untuk normalisasi posterior bebas underflow numerik, kemudian dipetakan kembali ke skala rating bintang (1.0 - 5.0).
                </p>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-3.5 border-t border-slate-700/60 bg-slate-900/60 flex items-center justify-between">
            <span class="text-[11px] text-slate-400">Terverifikasi Sesuai Naskah Ilmiah Jurnal RABIT</span>
            <div class="flex items-center gap-2">
                <a id="modal-full-link" href="#" class="px-3.5 py-1.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-white font-bold text-xs flex items-center gap-1.5 transition-all shadow-md shadow-cyan-500/25">
                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                    <span>Buka Transparansi Penuh (LaTeX)</span>
                </a>
                <button onclick="closeMathModal()" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-all">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openMathModal(movie, profile) {
        document.getElementById('modal-movie-img').src = movie.image;
        document.getElementById('modal-movie-id').innerText = 'Movie ID: ' + movie.movieId;
        document.getElementById('modal-movie-year').innerText = 'Tahun: ' + (movie.year || 'N/A');
        document.getElementById('modal-movie-title').innerText = movie.title;
        document.getElementById('modal-match-percent').innerText = movie.match_percentage + '% Match';
        document.getElementById('modal-pred-rating').innerText = '★ ' + movie.predicted_rating + ' / 5.0';

        // Genres Badges
        const genresContainer = document.getElementById('modal-movie-genres');
        genresContainer.innerHTML = '';
        if (movie.genres && movie.genres.length > 0) {
            movie.genres.forEach(g => {
                const badge = document.createElement('span');
                badge.className = 'px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30';
                badge.innerText = g;
                genresContainer.appendChild(badge);
            });
        }

        // Mean Rating & Prior
        document.getElementById('modal-mean-rating').innerText = profile.mean_rating;
        document.getElementById('modal-prior-c1').innerText = profile.prior_c1 + ' (' + (profile.prior_c1 * 100).toFixed(1) + '%)';
        document.getElementById('modal-prior-c0').innerText = profile.prior_c0 + ' (' + (profile.prior_c0 * 100).toFixed(1) + '%)';

        // Genre breakdown active
        const breakdownContainer = document.getElementById('modal-genre-breakdown');
        breakdownContainer.innerHTML = '';
        if (movie.genre_breakdown) {
            const activeGenres = Object.values(movie.genre_breakdown).filter(gb => gb.is_present);
            if (activeGenres.length === 0) {
                breakdownContainer.innerHTML = '<div class="text-slate-400 italic text-[11px]">Tidak ada genre spesifik terdaftar pada film ini.</div>';
            } else {
                activeGenres.forEach(g => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between p-2 rounded-lg bg-slate-950 border border-slate-800 text-[11px]';
                    row.innerHTML = `
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                            <span class="font-bold text-white">${g.genre}</span>
                            <span class="text-[10px] text-cyan-400/80 font-mono">(Aktif)</span>
                        </div>
                        <div class="flex items-center gap-3 font-mono">
                            <span class="text-emerald-400 text-[10px]">P(x|C1): ${Number(g.p_c1).toFixed(4)}</span>
                            <span class="text-rose-400 text-[10px]">P(x|C0): ${Number(g.p_c0).toFixed(4)}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${g.ratio >= 1.0 ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300'}">
                                ${Number(g.ratio).toFixed(2)}x
                            </span>
                        </div>
                    `;
                    breakdownContainer.appendChild(row);
                });
            }
        }

        // Log likelihood & rating
        document.getElementById('modal-log-c1').innerText = movie.log_c1 ?? 'N/A';
        document.getElementById('modal-log-c0').innerText = movie.log_c0 ?? 'N/A';
        document.getElementById('modal-post-final').innerText = movie.posterior_c1 + ' (' + movie.match_percentage + '%)';
        document.getElementById('modal-rating-calc').innerText = profile.mean_rating + ' + (' + movie.posterior_c1 + ' - 0.5) * 2.0 = ' + movie.predicted_rating;

        // Full film detail link
        const fullLinkEl = document.getElementById('modal-full-link');
        if (fullLinkEl) {
            fullLinkEl.href = "/movie/" + movie.movieId;
        }

        // Show modal
        const modal = document.getElementById('math-modal');
        modal.classList.remove('hidden');
        if (window.lucide) {
            lucide.createIcons();
        }
        if (window.MathJax && MathJax.typesetPromise) {
            MathJax.typesetPromise();
        }
    }

    function closeMathModal() {
        document.getElementById('math-modal').classList.add('hidden');
    }

    // Close modal on click outside
    document.getElementById('math-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeMathModal();
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMathModal();
        }
    });
</script>
@endpush
@endsection
