@extends('layouts.cinematch')

@section('title', 'Administrator Dashboard & Manajemen Poster — CineMatch')

@section('content')
<div
    x-data="{
        showAddModal: false,
        showEditModal: false,
        editMovie: {
            id: '',
            title: '',
            genres: '',
            description: '',
            duration: '',
            image: '',
            poster_url: ''
        },
        previewImage: null,
        previewAddImage: null,
        autoFetching: false,
        triggerAutoFetch() {
            if (!this.editMovie.id) return;
            this.autoFetching = true;
            fetch('/admin/movies/' + this.editMovie.id + '/auto-poster', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.autoFetching = false;
                if (data.success && data.poster_url) {
                    this.editMovie.poster_url = data.poster_url;
                    this.previewImage = data.poster_url;
                } else {
                    alert('Poster tidak ditemukan secara otomatis di ensiklopedia. Anda bisa memasukkan URL poster manual.');
                }
            })
            .catch(err => {
                this.autoFetching = false;
                alert('Gagal menghubungi server: ' + err.message);
            });
        },
        openEdit(movie) {
            this.editMovie = { ...movie };
            this.previewImage = movie.image;
            this.showEditModal = true;
        },
        handleFilePreview(e, target) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (event) => {
                    if (target === 'edit') this.previewImage = event.target.result;
                    if (target === 'add') this.previewAddImage = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        }
    }"
    class="pt-24 pb-20 container mx-auto px-4 md:px-8 max-w-7xl space-y-10"
>

    <!-- Header Section -->
    <div class="border-b border-white/10 pb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-black uppercase tracking-wider text-brand-primary">PANEL KENDALI & KATALOG</span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight mt-1">
                Dashboard Admin & Manajemen Poster Film
            </h1>
            <p class="text-xs sm:text-sm text-white/50 mt-1 max-w-2xl">
                Kelola katalog sinema, unggah atau perbarui gambar poster film, serta pantau performa model Content-Based Bernoulli Naive Bayes.
            </p>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <form action="{{ route('movies.auto-poster-batch') }}" method="POST" onsubmit="return confirm('Tarik poster resmi otomatis dari Wikipedia API untuk 25 film berikutnya?');">
                @csrf
                <input type="hidden" name="limit" value="25">
                <button
                    type="submit"
                    class="px-4 py-2.5 rounded-2xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition-all flex items-center gap-2 hover:scale-105 active:scale-95 cursor-pointer shadow-lg"
                    title="Tarik poster film secara otomatis dari Wikipedia"
                >
                    <i data-lucide="sparkles" class="w-4 h-4 text-amber-400"></i>
                    <span>Tarik Poster Otomatis (Batch 25)</span>
                </button>
            </form>

            <button
                @click="showAddModal = true; previewAddImage = null;"
                type="button"
                class="px-5 py-2.5 rounded-2xl bg-brand-primary hover:bg-brand-secondary text-white text-xs font-extrabold shadow-lg shadow-brand-primary/25 transition-all flex items-center gap-2 hover:scale-105 active:scale-95 cursor-pointer"
            >
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Tambah Film Baru</span>
            </button>

            <span class="px-3.5 py-2 rounded-2xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-xs font-bold flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Database Aktif</span>
            </span>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs sm:text-sm flex items-center justify-between gap-3 shadow-lg shadow-emerald-500/10">
            <div class="flex items-center gap-2.5">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-400 flex-shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs sm:text-sm flex items-center justify-between gap-3 shadow-lg shadow-rose-500/10">
            <div class="flex items-center gap-2.5">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-400 flex-shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-400 hover:text-white">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- 4 KPI Metrics Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 space-y-2 shadow-xl">
            <div class="flex items-center justify-between text-white/40">
                <span class="text-xs font-bold uppercase tracking-wider">Total Film Katalog</span>
                <i data-lucide="film" class="w-4 h-4 text-brand-primary"></i>
            </div>
            <span class="text-3xl sm:text-4xl font-black text-white font-mono block">{{ number_format($totalMovies, 0, ',', '.') }}</span>
            <span class="text-[11px] text-white/40">MovieLens Small Dataset</span>
        </div>

        <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 space-y-2 shadow-xl">
            <div class="flex items-center justify-between text-white/40">
                <span class="text-xs font-bold uppercase tracking-wider">Total Transaksi Rating</span>
                <i data-lucide="star" class="w-4 h-4 text-amber-400"></i>
            </div>
            <span class="text-3xl sm:text-4xl font-black text-white font-mono block">{{ number_format($totalRatings, 0, ',', '.') }}</span>
            <span class="text-[11px] text-white/40">Skala 0.5 - 5.0</span>
        </div>

        <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 space-y-2 shadow-xl">
            <div class="flex items-center justify-between text-white/40">
                <span class="text-xs font-bold uppercase tracking-wider">Akun Pengguna</span>
                <i data-lucide="users" class="w-4 h-4 text-cyan-400"></i>
            </div>
            <span class="text-3xl sm:text-4xl font-black text-white font-mono block">{{ number_format($totalUsers, 0, ',', '.') }}</span>
            <span class="text-[11px] text-white/40">Fokus Penelitian User 1 (232 Rating)</span>
        </div>

        <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 space-y-2 shadow-xl">
            <div class="flex items-center justify-between text-white/40">
                <span class="text-xs font-bold uppercase tracking-wider">Total Watchlist</span>
                <i data-lucide="bookmark" class="w-4 h-4 text-emerald-400"></i>
            </div>
            <span class="text-3xl sm:text-4xl font-black text-white font-mono block">{{ number_format($totalWatchlists, 0, ',', '.') }}</span>
            <span class="text-[11px] text-white/40">Interaksi Pengunjung</span>
        </div>
    </div>

    <!-- MAIN SECTION: MANAJEMEN POSTER & KATALOG FILM -->
    <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-6 shadow-2xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-white/5">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-lg">🖼️</span>
                    <h2 class="text-xl font-black text-white tracking-tight">Manajemen Gambar Poster Film</h2>
                </div>
                <p class="text-xs text-white/50 mt-1">
                    Cari film berdasarkan judul atau ID, lalu unggah file gambar (JPG/PNG) atau masukkan tautan URL poster agar tampilan film sesuai dengan judul aslinya.
                </p>
            </div>

            <!-- Search Form in Admin -->
            <form action="{{ url()->current() }}" method="GET" class="flex items-center gap-2 w-full md:w-auto">
                <div class="relative flex-1 md:w-80">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="Cari judul film atau Movie ID..."
                        class="w-full bg-white/5 border border-white/10 hover:border-white/20 focus:border-brand-primary rounded-xl py-2.5 pl-10 pr-4 text-xs font-medium text-white placeholder-white/40 focus:outline-none focus:ring-1 focus:ring-brand-primary transition-all"
                    />
                    <button
                        type="submit"
                        class="absolute left-3 top-1/2 -translate-y-1/2 text-white/40 hover:text-brand-primary p-0.5 cursor-pointer transition-colors"
                        title="Klik untuk mencari"
                    >
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </button>
                </div>
                <button
                    type="submit"
                    class="px-5 py-2.5 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-extrabold rounded-xl transition-all shadow-lg shadow-brand-primary/25 cursor-pointer flex items-center gap-1.5 shrink-0"
                >
                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    <span>Cari Film</span>
                </button>
                @if(!empty($search))
                    <a
                        href="{{ url()->current() }}"
                        class="px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white/80 hover:text-white text-xs font-bold rounded-xl transition-all border border-white/10 shrink-0 flex items-center gap-1"
                        title="Reset Pencarian"
                    >
                        <span>&times; Reset</span>
                    </a>
                @endif
            </form>
        </div>

        <!-- Movie Catalog Grid with Poster Preview -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
            @forelse($moviesList as $movie)
                @php
                    $posterUrl = $recommender->getPosterUrl($movie->title, $movie->poster_filename);
                    $hasCustomPoster = !empty($movie->poster_filename);
                    $movieData = [
                        'id'          => $movie->movieId,
                        'title'       => $movie->title,
                        'genres'      => $movie->genres,
                        'description' => $movie->description ?? '',
                        'duration'    => $movie->duration ?? '120m',
                        'image'       => $posterUrl,
                        'poster_url'  => $hasCustomPoster && str_starts_with($movie->poster_filename, 'http') ? $movie->poster_filename : '',
                    ];
                @endphp
                <div class="bg-[#181818] border border-white/5 hover:border-brand-primary/40 rounded-2xl overflow-hidden transition-all duration-300 flex flex-col group">
                    <!-- Poster Thumbnail -->
                    <div class="aspect-[2/3] relative overflow-hidden bg-black/60">
                        <img
                            src="{{ $posterUrl }}"
                            alt="{{ $movie->title }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            loading="lazy"
                        />
                        <div class="absolute top-2 left-2 flex items-center gap-1">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-black/80 text-white border border-white/20">
                                #{{ $movie->movieId }}
                            </span>
                            @if($hasCustomPoster)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-500/90 text-white border border-emerald-400">
                                    Custom
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-black/60 text-white/60 border border-white/10">
                                    Default
                                </span>
                            @endif
                        </div>

                        <!-- Hover Overlay to Quick Change -->
                        <div class="absolute inset-0 bg-black/75 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center p-3 gap-2 text-center">
                            <button
                                @click="openEdit({{ json_encode($movieData) }})"
                                type="button"
                                class="px-4 py-2 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-black rounded-xl transition-all shadow-lg flex items-center gap-1.5 cursor-pointer"
                            >
                                <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                <span>Ganti Poster</span>
                            </button>
                            <a
                                href="{{ route('cinematch.show', $movie->movieId) }}"
                                target="_blank"
                                class="px-3 py-1.5 bg-white/20 hover:bg-white/30 text-white text-[11px] font-semibold rounded-lg transition-all flex items-center gap-1"
                            >
                                <i data-lucide="external-link" class="w-3 h-3"></i>
                                <span>Lihat Halaman Film</span>
                            </a>
                        </div>
                    </div>

                    <!-- Movie Info & Buttons -->
                    <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                        <div class="space-y-1">
                            <h4 class="text-xs font-black text-white line-clamp-1" title="{{ $movie->title }}">
                                {{ $movie->title }}
                            </h4>
                            <div class="flex flex-wrap gap-1">
                                @foreach(array_slice(explode('|', $movie->genres ?? ''), 0, 3) as $g)
                                    <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-white/5 text-white/60">
                                        {{ $g }}
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <!-- Action Bar -->
                        <div class="pt-2 border-t border-white/5 flex items-center justify-between gap-2">
                            <button
                                @click="openEdit({{ json_encode($movieData) }})"
                                type="button"
                                class="flex-1 py-1.5 px-2 bg-white/10 hover:bg-brand-primary text-white text-[11px] font-bold rounded-lg transition-all flex items-center justify-center gap-1 cursor-pointer"
                            >
                                <i data-lucide="edit-3" class="w-3 h-3"></i>
                                <span>Edit & Poster</span>
                            </button>

                            <form action="{{ route('movies.destroy', $movie->movieId) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus film ini dari database?');">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="p-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500 text-rose-400 hover:text-white transition-all cursor-pointer"
                                    title="Hapus Film"
                                >
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-16 text-center space-y-3">
                    <div class="w-16 h-16 rounded-full bg-white/5 flex items-center justify-center mx-auto text-white/30">
                        <i data-lucide="film" class="w-8 h-8"></i>
                    </div>
                    <p class="text-white/60 text-sm font-bold">Film tidak ditemukan untuk kata kunci "{{ $search }}"</p>
                    <a href="{{ route('cinematch.admin') }}" class="inline-block text-xs text-brand-primary hover:underline">Tampilkan semua film</a>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($moviesList->hasPages())
            <div class="pt-6 border-t border-white/5 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/60">
                <div>
                    Menampilkan <strong class="text-white">{{ $moviesList->firstItem() }}</strong> - <strong class="text-white">{{ $moviesList->lastItem() }}</strong> dari <strong class="text-white">{{ number_format($moviesList->total(), 0, ',', '.') }}</strong> film
                </div>
                <div>
                    {{ $moviesList->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- CHARTS SECTION: Genre Distribution & Rating Distribution -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Genre Distribution Chart -->
        <div class="lg:col-span-8 bg-[#121212] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-white/5">
                <div>
                    <h3 class="text-base font-black text-white">Distribusi 17 Fitur Genre MovieLens</h3>
                    <p class="text-xs text-white/50">Frekuensi kemunculan genre film dalam ruang dimensi vektor Naive Bayes.</p>
                </div>
                <span class="text-xs text-brand-primary font-bold">17 Kategori</span>
            </div>

            <div class="h-80 w-full relative">
                <canvas id="genreDistributionChart"></canvas>
            </div>
        </div>

        <!-- Rating Distribution Chart -->
        <div class="lg:col-span-4 bg-[#121212] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-white/5">
                <div>
                    <h3 class="text-base font-black text-white">Distribusi Rating</h3>
                    <p class="text-xs text-white/50">Sebaran nilai 0.5 - 5.0.</p>
                </div>
            </div>

            <div class="h-80 w-full relative">
                <canvas id="ratingDistributionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- MODEL TRAINING LOGS -->
    <div class="bg-[#121212] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-4 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-white/5">
            <h3 class="text-base font-black text-white flex items-center gap-2">
                <i data-lucide="activity" class="w-4 h-4 text-brand-primary"></i>
                <span>Log Pembaruan Model Naive Bayes Terakhir</span>
            </h3>
            <span class="text-[10px] text-white/40">Dihitung otomatis saat pengunjung memberi rating</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-white/70">
                <thead class="text-[10px] uppercase font-black text-white/40 border-b border-white/5">
                    <tr>
                        <th class="py-2.5 px-3">User ID</th>
                        <th class="py-2.5 px-3 text-center">Total Rating</th>
                        <th class="py-2.5 px-3 text-center">Mean ($\bar{r}_u$)</th>
                        <th class="py-2.5 px-3 text-center">C₁ / C₀</th>
                        <th class="py-2.5 px-3 text-center">Prior $P(C_1)$</th>
                        <th class="py-2.5 px-3 text-right">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5 font-mono">
                    @forelse($trainingLogs as $log)
                        <tr class="hover:bg-white/5">
                            <td class="py-2.5 px-3 font-bold text-white font-sans">User #{{ $log->user_id }}</td>
                            <td class="py-2.5 px-3 text-center">{{ $log->total_ratings }}</td>
                            <td class="py-2.5 px-3 text-center font-bold text-amber-400">{{ $log->mean_rating }}</td>
                            <td class="py-2.5 px-3 text-center text-xs">
                                <span class="text-emerald-400 font-bold">{{ $log->c1_count }}</span> / <span class="text-rose-400 font-bold">{{ $log->c0_count }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-center text-cyan-400 font-bold">{{ number_format($log->prior_c1, 2) }}</td>
                            <td class="py-2.5 px-3 text-right text-[10px] text-white/40 font-sans">{{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-white/40 font-sans">
                                Belum ada catatan log pembaruan model.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ============================================================= -->
    <!-- MODAL 1: GANTI POSTER & EDIT INFORMASI FILM                   -->
    <!-- ============================================================= -->
    <div
        x-show="showEditModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md"
        style="display: none;"
    >
        <div
            @click.away="showEditModal = false"
            class="bg-[#181818] border border-white/10 rounded-3xl max-w-2xl w-full p-6 sm:p-8 space-y-6 shadow-2xl max-h-[90vh] overflow-y-auto"
        >
            <div class="flex items-center justify-between border-b border-white/10 pb-4">
                <div class="flex items-center gap-2.5">
                    <span class="text-xl">🖼️</span>
                    <div>
                        <h3 class="text-lg font-black text-white">Ganti Poster & Edit Film</h3>
                        <p class="text-xs text-white/50">Movie ID: #<span x-text="editMovie.id" class="font-mono"></span></p>
                    </div>
                </div>
                <button @click="showEditModal = false" class="text-white/40 hover:text-white p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Form Edit & Ganti Poster -->
            <form
                :action="'/admin/movies/' + editMovie.id"
                method="POST"
                enctype="multipart/form-data"
                class="space-y-5"
            >
                @csrf

                <!-- Poster Preview & Upload Section -->
                <div class="flex flex-col sm:flex-row items-center gap-6 p-4 rounded-2xl bg-black/50 border border-white/10">
                    <!-- Preview Image -->
                    <div class="w-32 aspect-[2/3] rounded-xl overflow-hidden bg-black/80 border border-white/20 flex-shrink-0 shadow-lg relative">
                        <img
                            :src="previewImage || editMovie.image"
                            alt="Poster Preview"
                            class="w-full h-full object-cover"
                        />
                    </div>

                    <!-- Upload Controls -->
                    <div class="flex-1 space-y-3 w-full">
                        <div>
                            <label class="text-xs font-bold text-white block mb-1">
                                Opsi 1: Unggah File Gambar Poster (JPG, PNG, WebP)
                            </label>
                            <input
                                type="file"
                                name="poster"
                                accept="image/*"
                                @change="handleFilePreview($event, 'edit')"
                                class="w-full text-xs text-white/70 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand-primary file:text-white hover:file:bg-brand-secondary cursor-pointer"
                            />
                            <p class="text-[10px] text-white/40 mt-1">Ukuran maksimal 4MB. Format: JPG, PNG, WebP.</p>
                        </div>

                        <div class="pt-2 border-t border-white/10 space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-bold text-white block">
                                    Opsi 2: Tautan URL Poster Film
                                </label>
                                <button
                                    type="button"
                                    @click="triggerAutoFetch()"
                                    :disabled="autoFetching"
                                    class="text-[11px] font-extrabold text-amber-400 hover:text-amber-300 bg-amber-400/10 hover:bg-amber-400/20 border border-amber-400/30 px-2.5 py-1 rounded-lg transition-all flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                                >
                                    <i data-lucide="sparkles" class="w-3 h-3" :class="autoFetching ? 'animate-spin' : ''"></i>
                                    <span x-text="autoFetching ? 'Mencari...' : 'Tarik Otomatis Wikipedia'"></span>
                                </button>
                            </div>
                            <input
                                type="url"
                                name="poster_url"
                                x-model="editMovie.poster_url"
                                @input="if(editMovie.poster_url) previewImage = editMovie.poster_url"
                                placeholder="https://upload.wikimedia.org/... atau link gambar poster lainnya"
                                class="w-full bg-[#121212] border border-white/10 rounded-xl px-3 py-2 text-xs text-white placeholder-white/30 focus:outline-none focus:border-brand-primary"
                            />
                        </div>
                    </div>
                </div>

                <!-- Judul Film -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-white">Judul Film (Beserta Tahun)</label>
                    <input
                        type="text"
                        name="title"
                        x-model="editMovie.title"
                        required
                        class="w-full bg-black/50 border border-white/10 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-primary font-semibold"
                    />
                </div>

                <!-- Genre Film -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-white">Kombinasi Genre (Pisahkan dengan tanda pipa | )</label>
                    <input
                        type="text"
                        name="genres"
                        x-model="editMovie.genres"
                        required
                        class="w-full bg-black/50 border border-white/10 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-primary font-mono"
                    />
                    <div class="flex flex-wrap gap-1 pt-1">
                        @foreach($allGenres as $g)
                            <button
                                type="button"
                                @click="editMovie.genres = editMovie.genres ? (editMovie.genres.includes('{{ $g }}') ? editMovie.genres : editMovie.genres + '|{{ $g }}') : '{{ $g }}'"
                                class="px-2 py-0.5 rounded text-[10px] font-bold bg-white/5 hover:bg-brand-primary text-white/60 hover:text-white transition-colors"
                            >
                                + {{ $g }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Sinopsis -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-white">Sinopsis / Ringkasan Cerita</label>
                    <textarea
                        name="description"
                        x-model="editMovie.description"
                        rows="3"
                        class="w-full bg-black/50 border border-white/10 rounded-xl p-3 text-xs text-white focus:outline-none focus:border-brand-primary resize-none"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-white/10">
                    <button
                        @click="showEditModal = false"
                        type="button"
                        class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-all"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-6 py-2.5 rounded-xl bg-brand-primary hover:bg-brand-secondary text-white text-xs font-black shadow-lg shadow-brand-primary/30 transition-all flex items-center gap-1.5 cursor-pointer"
                    >
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================= -->
    <!-- MODAL 2: TAMBAH FILM BARU                                     -->
    <!-- ============================================================= -->
    <div
        x-show="showAddModal"
        x-transition
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md"
        style="display: none;"
    >
        <div
            @click.away="showAddModal = false"
            class="bg-[#181818] border border-white/10 rounded-3xl max-w-2xl w-full p-6 sm:p-8 space-y-6 shadow-2xl max-h-[90vh] overflow-y-auto"
        >
            <div class="flex items-center justify-between border-b border-white/10 pb-4">
                <div class="flex items-center gap-2.5">
                    <span class="text-xl">🎬</span>
                    <div>
                        <h3 class="text-lg font-black text-white">Tambah Film Baru ke Katalog</h3>
                        <p class="text-xs text-white/50">Lengkapi judul, genre, dan poster film.</p>
                    </div>
                </div>
                <button @click="showAddModal = false" class="text-white/40 hover:text-white p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Form Tambah Film -->
            <form
                action="{{ route('movies.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="space-y-5"
            >
                @csrf

                <!-- Poster Input -->
                <div class="flex flex-col sm:flex-row items-center gap-6 p-4 rounded-2xl bg-black/50 border border-white/10">
                    <div class="w-28 aspect-[2/3] rounded-xl overflow-hidden bg-black/80 border border-white/20 flex-shrink-0 shadow-lg flex items-center justify-center">
                        <template x-if="previewAddImage">
                            <img :src="previewAddImage" class="w-full h-full object-cover" />
                        </template>
                        <template x-if="!previewAddImage">
                            <div class="text-center p-2 text-white/30 text-[10px]">
                                <i data-lucide="image" class="w-6 h-6 mx-auto mb-1"></i>
                                <span>Preview Poster</span>
                            </div>
                        </template>
                    </div>

                    <div class="flex-1 space-y-3 w-full">
                        <div>
                            <label class="text-xs font-bold text-white block mb-1">Unggah File Poster (JPG/PNG/WebP)</label>
                            <input
                                type="file"
                                name="poster"
                                accept="image/*"
                                @change="handleFilePreview($event, 'add')"
                                class="w-full text-xs text-white/70 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand-primary file:text-white hover:file:bg-brand-secondary cursor-pointer"
                            />
                        </div>
                        <div class="pt-2 border-t border-white/10">
                            <label class="text-xs font-bold text-white block mb-1">Atau Tempel URL Gambar Poster</label>
                            <input
                                type="url"
                                name="poster_url"
                                @input="if($event.target.value) previewAddImage = $event.target.value"
                                placeholder="https://image.tmdb.org/... / url gambar poster"
                                class="w-full bg-[#121212] border border-white/10 rounded-xl px-3 py-2 text-xs text-white placeholder-white/30 focus:outline-none focus:border-brand-primary"
                            />
                        </div>
                    </div>
                </div>

                <!-- Judul Film -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-white">Judul Film</label>
                    <input
                        type="text"
                        name="title"
                        required
                        placeholder="Contoh: Interstellar (2014)"
                        class="w-full bg-black/50 border border-white/10 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-primary"
                    />
                </div>

                <!-- Genre Film -->
                <div class="space-y-1" x-data="{ addGenres: 'Sci-Fi|Adventure' }">
                    <label class="text-xs font-bold text-white">Kombinasi Genre (Pisahkan dengan tanda pipa | )</label>
                    <input
                        type="text"
                        name="genres"
                        x-model="addGenres"
                        required
                        class="w-full bg-black/50 border border-white/10 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-primary font-mono"
                    />
                    <div class="flex flex-wrap gap-1 pt-1">
                        @foreach($allGenres as $g)
                            <button
                                type="button"
                                @click="addGenres = addGenres ? (addGenres.includes('{{ $g }}') ? addGenres : addGenres + '|{{ $g }}') : '{{ $g }}'"
                                class="px-2 py-0.5 rounded text-[10px] font-bold bg-white/5 hover:bg-brand-primary text-white/60 hover:text-white transition-colors"
                            >
                                + {{ $g }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Sinopsis -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-white">Sinopsis / Ringkasan Cerita</label>
                    <textarea
                        name="description"
                        rows="3"
                        placeholder="Sinopsis film..."
                        class="w-full bg-black/50 border border-white/10 rounded-xl p-3 text-xs text-white focus:outline-none focus:border-brand-primary resize-none"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-white/10">
                    <button
                        @click="showAddModal = false"
                        type="button"
                        class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-all"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-6 py-2.5 rounded-xl bg-brand-primary hover:bg-brand-secondary text-white text-xs font-black shadow-lg shadow-brand-primary/30 transition-all flex items-center gap-1.5 cursor-pointer"
                    >
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>Tambahkan Film</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Genre Distribution Chart
        const genreCtx = document.getElementById('genreDistributionChart');
        if (genreCtx) {
            const genreData = @json($genreCounts);
            new Chart(genreCtx, {
                type: 'bar',
                data: {
                    labels: Object.keys(genreData),
                    datasets: [{
                        label: 'Jumlah Film',
                        data: Object.values(genreData),
                        backgroundColor: '#e50914',
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: 'rgba(255,255,255,0.7)', font: { size: 10 } }, grid: { display: false } },
                        y: { ticks: { color: 'rgba(255,255,255,0.5)' }, grid: { color: 'rgba(255,255,255,0.06)' } }
                    }
                }
            });
        }

        // Rating Distribution Chart
        const ratingCtx = document.getElementById('ratingDistributionChart');
        if (ratingCtx) {
            const ratingData = @json($ratingDistribution);
            new Chart(ratingCtx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(ratingData).map(r => r + ' ★'),
                    datasets: [{
                        data: Object.values(ratingData),
                        backgroundColor: [
                            '#e50914', '#ff3d47', '#ff666e', '#ff8f95',
                            '#fbbf24', '#f59e0b', '#10b981', '#06b6d4', '#3b82f6', '#8b5cf6'
                        ],
                        borderWidth: 0,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: 'rgba(255,255,255,0.7)', font: { size: 10 } }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
@endsection
