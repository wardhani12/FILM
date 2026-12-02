<!-- Modal Detail Film (Quick View Sinema) -->
<div id="modal-evaluasi-film" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <!-- Backdrop Blur -->
    <div class="fixed inset-0 bg-black/85 backdrop-blur-md transition-opacity" onclick="closeFilmModal()"></div>

    <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-6">
        <div class="relative transform overflow-hidden rounded-3xl bg-[#121212] border border-white/10 text-left shadow-[0_25px_60px_-15px_rgba(0,0,0,0.9)] transition-all sm:my-8 w-full max-w-3xl p-6 md:p-8 space-y-6">

            <!-- Close Button -->
            <button onclick="closeFilmModal()" type="button" aria-label="Tutup Detail" class="absolute top-5 right-5 text-white/50 hover:text-white bg-white/5 hover:bg-white/10 p-2.5 rounded-full transition-all focus:outline-none z-20">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            <!-- Modal Header Badge -->
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-brand-primary text-white shadow-sm shadow-brand-primary/30">
                    <i data-lucide="film" class="w-3.5 h-3.5"></i>
                    <span>Detail Film</span>
                </span>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/10 text-white/70 border border-white/10">
                    Katalog Sinema
                </span>
            </div>

            <!-- Content Grid: Poster on Left, Film Details on Right -->
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 items-start">
                <!-- Left: Movie Poster Card (5 cols) -->
                <div class="sm:col-span-5 space-y-3">
                    <div class="relative rounded-2xl overflow-hidden aspect-[2/3] bg-black/40 border border-white/10 shadow-2xl group">
                        <img id="film-modal-img" src="" alt="Poster Film" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-black/30 pointer-events-none"></div>

                        <!-- Top Rating Badge -->
                        <div class="absolute top-3 left-3 flex items-center gap-1 bg-black/75 backdrop-blur-md px-2.5 py-1 rounded-xl border border-white/10 text-xs font-extrabold text-amber-400">
                            <i data-lucide="star" class="w-3.5 h-3.5 fill-amber-400 text-amber-400"></i>
                            <span id="film-modal-rating">0.0</span>
                        </div>

                        <!-- Quality Badge -->
                        <div class="absolute top-3 right-3 px-2 py-0.5 rounded-md bg-white/20 backdrop-blur-md text-[10px] font-black uppercase tracking-wider text-white border border-white/20">
                            4K UHD
                        </div>

                        <!-- Bottom Meta on Poster -->
                        <div class="absolute bottom-3 inset-x-3 text-center">
                            <span id="film-modal-year-bottom" class="text-xs font-bold text-white/90 drop-shadow"></span>
                        </div>
                    </div>

                    <!-- Spek Media Card -->
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/5 space-y-2 text-xs text-white/60">
                        <div class="flex items-center justify-between">
                            <span>Format Audio:</span>
                            <span class="font-semibold text-white/90">Dolby Atmos 5.1</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Kualitas:</span>
                            <span class="font-semibold text-emerald-400">Ultra HD / HDR</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Kategori Usia:</span>
                            <span class="font-semibold text-white/90">Semua Umur (SU)</span>
                        </div>
                    </div>
                </div>

                <!-- Right: Full Film Details (7 cols) -->
                <div class="sm:col-span-7 space-y-4">
                    <!-- Title & Year -->
                    <div class="space-y-1">
                        <h2 id="film-modal-heading" class="text-2xl sm:text-3xl font-black text-white leading-tight uppercase tracking-tight">
                            Judul Film
                        </h2>
                        <p id="film-modal-title" class="text-xs text-white/50 italic"></p>
                    </div>

                    <!-- Meta Tags Row (Year, Duration, Rating) -->
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span id="film-modal-year-pill" class="text-xs font-bold text-white/80 bg-white/10 px-2.5 py-1 rounded-lg">
                            1995
                        </span>
                        <span id="film-modal-duration-pill" class="text-xs font-bold text-white/80 bg-white/10 px-2.5 py-1 rounded-lg">
                            120 Menit
                        </span>
                        <div class="flex items-center gap-1 text-xs font-bold text-amber-400 bg-amber-400/10 px-2.5 py-1 rounded-lg border border-amber-400/20">
                            <i data-lucide="star" class="w-3.5 h-3.5 fill-amber-400"></i>
                            <span id="film-modal-rating-score">0.0 / 5.0</span>
                        </div>
                    </div>

                    <!-- Genre Pills -->
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-bold text-white/40 uppercase tracking-wider block">Kategori Genre:</span>
                        <div id="film-modal-genres" class="flex flex-wrap gap-1.5">
                            <!-- Populated by JS -->
                        </div>
                    </div>

                    <!-- Sinopsis Film -->
                    <div class="space-y-2 pt-1">
                        <h4 class="text-xs font-black uppercase tracking-wider text-white/60 flex items-center gap-1.5">
                            <i data-lucide="align-left" class="w-3.5 h-3.5 text-brand-primary"></i>
                            Sinopsis Cerita Film
                        </h4>
                        <div class="bg-white/[0.03] border border-white/5 rounded-2xl p-4">
                            <p id="film-modal-synopsis" class="text-xs sm:text-sm text-white/80 leading-relaxed font-normal">
                                Memuat detail sinopsis film...
                            </p>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="pt-3 border-t border-white/10 flex flex-wrap items-center gap-3">
                        <!-- Play / Tonton Button -->
                        <a id="film-modal-watch-link" href="#" class="flex-1 py-3 px-5 rounded-xl bg-brand-primary hover:bg-brand-secondary text-white font-extrabold text-sm transition-all shadow-lg shadow-brand-primary/30 flex items-center justify-center gap-2 hover:scale-[1.02]">
                            <i data-lucide="play" class="w-4 h-4 fill-white text-white"></i>
                            <span>Putar Film</span>
                        </a>

                        <!-- Detail Halaman Lengkap Button -->
                        <a id="film-modal-detail-link" href="#" class="py-3 px-5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-sm transition-all border border-white/10 flex items-center justify-center gap-2 hover:scale-[1.02]">
                            <i data-lucide="info" class="w-4 h-4"></i>
                            <span>Halaman Lengkap</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    /**
     * Fungsi Global: Membuka Modal Detail Film Saat Kartu Diklik
     */
    function openFilmModal(event, movieData) {
        if (event && event.preventDefault) {
            event.preventDefault();
        }

        const modal = document.getElementById('modal-evaluasi-film');
        if (!modal) return;

        // Tampilkan modal
        modal.classList.remove('hidden');

        // Isi data awal dari movieData
        const movieId = movieData.id || movieData.movieId;
        const title = movieData.title || 'Film';
        const cleanTitle = movieData.cleanTitle || title.replace(/\s*\(\d{4}\).*/, '').trim();
        const image = movieData.image || 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?q=80&w=400&auto=format&fit=crop';
        const rating = movieData.rating ? Number(movieData.rating).toFixed(1) : (movieData.actual_rating ? Number(movieData.actual_rating).toFixed(1) : '3.5');
        const year = movieData.year || 'N/A';
        const duration = movieData.duration || '120m';
        const genres = Array.isArray(movieData.genres) ? movieData.genres : (movieData.genres ? movieData.genres.split('|') : []);
        const defaultDesc = movieData.description || ("Film sinema pilihan dari katalog MovieLens dengan alur cerita menarik dan kombinasi genre " + genres.slice(0, 3).join(', ') + ".");

        document.getElementById('film-modal-img').src = image;
        document.getElementById('film-modal-rating').innerText = rating;
        document.getElementById('film-modal-rating-score').innerText = rating + ' / 5.0';
        document.getElementById('film-modal-title').innerText = title !== cleanTitle ? title : '';
        document.getElementById('film-modal-heading').innerText = cleanTitle;
        document.getElementById('film-modal-year-bottom').innerText = 'Tahun Rilis: ' + year;
        document.getElementById('film-modal-year-pill').innerText = year;
        document.getElementById('film-modal-duration-pill').innerText = duration;
        document.getElementById('film-modal-synopsis').innerText = defaultDesc;

        // Render Genres
        const genresEl = document.getElementById('film-modal-genres');
        genresEl.innerHTML = '';
        genres.forEach(g => {
            if (!g) return;
            const badge = document.createElement('span');
            badge.className = 'px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-white/90 border border-white/10';
            badge.innerText = g;
            genresEl.appendChild(badge);
        });

        // Set Link Putar & Halaman Detail Lengkap
        document.getElementById('film-modal-watch-link').href = "{{ url('/watch') }}/" + movieId;
        document.getElementById('film-modal-detail-link').href = "{{ url('/movie') }}/" + movieId;

        // Ambil data detail lengkap asinkron jika tersedia di server
        fetch("{{ url('/rekomendasi/quick-calc') }}/" + movieId)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.movie) {
                    if (data.movie.description) {
                        document.getElementById('film-modal-synopsis').innerText = data.movie.description;
                    }
                    if (data.movie.duration) {
                        document.getElementById('film-modal-duration-pill').innerText = data.movie.duration;
                    }
                }
            })
            .catch(err => {
                // Abaikan kesalahan fetch, fallback ke data bawaan yang sudah tampil
            });

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    function closeFilmModal() {
        const modal = document.getElementById('modal-evaluasi-film');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeFilmModal();
        }
    });
</script>
