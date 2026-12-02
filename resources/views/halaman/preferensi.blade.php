@extends('kerangka.app')

@section('title', 'MOVIX - Preferensi Pengguna & Riwayat Rating')

@section('content')
<div class="container mx-auto px-4 md:px-6 py-8 pt-24 space-y-8 max-w-7xl">

    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 pb-4 border-b border-white/10">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-brand-primary/20 text-brand-primary border border-brand-primary/30 flex items-center gap-1.5">
                    <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                    Profil Preferensi Pengguna
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/10 text-white/70">
                    User #{{ $userId }}
                </span>
            </div>
            <h1 class="text-3xl md:text-4xl font-black text-white tracking-tight">
                Riwayat Rating & Pemusatan Rata-rata (*Mean-Centering*)
            </h1>
            <p class="text-sm md:text-base text-white/60 mt-1 max-w-3xl">
                Setiap rating eksplisit yang Anda berikan akan dinormalisasi terhadap rata-rata subjektif personal ($\bar{r}_u = {{ $profile['mean_rating'] ?? 0 }}$) untuk membedakan kelas disukai ($C_1$) dan kurang disukai ($C_0$).
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('rekomendasi.index', ['userId' => $userId]) }}" class="px-4 py-2.5 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-bold rounded-xl transition-all shadow-lg shadow-brand-primary/25 flex items-center gap-2">
                <i data-lucide="sparkles" class="w-4 h-4"></i>
                <span>Lihat Rekomendasi Top-N</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-brand-primary/10 border border-brand-primary/40 text-brand-primary px-4 py-3 rounded-2xl flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </div>
    @endif

    <!-- Profile Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Card 1: Mean Centering Explanation -->
        <div class="bg-bg-card border border-white/10 rounded-2xl p-6">
            <h3 class="text-xs font-black uppercase tracking-wider text-white/50 mb-2">Ambang Batas Subjektivitas</h3>
            <div class="flex items-baseline gap-2">
                <span class="text-4xl font-black text-brand-primary">{{ $profile['mean_rating'] ?? 0 }}</span>
                <span class="text-sm text-white/60">/ 5.0 ($\bar{r}_u$)</span>
            </div>
            <p class="text-xs text-white/60 mt-2 leading-relaxed">
                Rating $\ge {{ $profile['mean_rating'] ?? 0 }}$ otomatis berstatus <strong>Relevan ($C_1$)</strong>. Rating di bawah nilai ini dikelompokkan ke <strong>Tidak Relevan ($C_0$)</strong>.
            </p>
        </div>

        <!-- Card 2: Kelas C1 vs C0 -->
        <div class="bg-bg-card border border-white/10 rounded-2xl p-6">
            <h3 class="text-xs font-black uppercase tracking-wider text-white/50 mb-2">Distribusi Histori Data Latih</h3>
            <div class="grid grid-cols-2 gap-3 mt-1">
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-xl p-3">
                    <span class="text-[11px] font-bold text-emerald-400 block uppercase">Kelas C1 (Suka)</span>
                    <span class="text-2xl font-black text-white">{{ $profile['c1_count'] ?? 0 }}</span>
                    <span class="text-[11px] text-white/50 block">P(C1) = {{ $profile['prior_c1'] ?? 0 }}</span>
                </div>
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-xl p-3">
                    <span class="text-[11px] font-bold text-rose-400 block uppercase">Kelas C0 (Kurang)</span>
                    <span class="text-2xl font-black text-white">{{ $profile['c0_count'] ?? 0 }}</span>
                    <span class="text-[11px] text-white/50 block">P(C0) = {{ $profile['prior_c0'] ?? 0 }}</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Form Beri Rating Cepat -->
        <div class="bg-gradient-to-br from-bg-card to-brand-primary/10 border border-brand-primary/30 rounded-2xl p-6">
            <h3 class="text-xs font-black uppercase tracking-wider text-brand-primary mb-2 flex items-center gap-1.5">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                Tambah / Ubah Rating Film
            </h3>
            <form action="{{ route('rekomendasi.simpan') }}" method="POST" class="space-y-3 mt-3">
                @csrf
                <input type="hidden" name="userId" value="{{ $userId }}">

                <div>
                    <label class="block text-[11px] font-bold text-white/60 mb-1">Pilih Judul Film:</label>
                    <select name="movieId" required class="w-full bg-bg-dark border border-white/20 rounded-xl p-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-brand-primary">
                        <option value="" disabled selected>-- Pilih film untuk dirating --</option>
                        @foreach($unratedMovies as $m)
                            <option value="{{ $m->movieId }}">{{ $m->title }} ({{ $m->genres }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-3">
                    <div class="flex-1">
                        <label class="block text-[11px] font-bold text-white/60 mb-1">Nilai Rating (1.0 - 5.0):</label>
                        <select name="rating" required class="w-full bg-bg-dark border border-white/20 rounded-xl p-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-brand-primary font-bold">
                            <option value="5.0">5.0 (Sangat Suka / Relevan)</option>
                            <option value="4.5">4.5 (Suka)</option>
                            <option value="4.0">4.0 (Bagus)</option>
                            <option value="3.5">3.5 (Cukup)</option>
                            <option value="3.0">3.0 (Biasa Saja)</option>
                            <option value="2.0">2.0 (Kurang Suka)</option>
                            <option value="1.0">1.0 (Tidak Suka)</option>
                        </select>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-brand-primary/30 flex items-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Rating History Table -->
    <div class="bg-bg-card border border-white/10 rounded-2xl overflow-hidden shadow-xl">
        <div class="p-6 border-b border-white/10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold text-white flex items-center gap-2">
                    <i data-lucide="list" class="w-5 h-5 text-brand-primary"></i>
                    Tabel 1: Data Sebelum & Sesudah Preprocessing (UserId: {{ $userId }})
                </h2>
                <p class="text-xs text-white/50 mt-1">
                    Menampilkan {{ $ratings->total() }} entitas film yang telah dinilai oleh pengguna ini, lengkap dengan transformasi mean-centering.
                </p>
            </div>

            <!-- Search inside ratings -->
            <form action="{{ route('rekomendasi.preferensi') }}" method="GET" class="w-full sm:w-64">
                <input type="hidden" name="userId" value="{{ $userId }}">
                <div class="relative">
                    <input
                        type="text"
                        name="q"
                        value="{{ $searchQuery }}"
                        placeholder="Cari dalam riwayat..."
                        class="w-full bg-bg-dark border border-white/15 rounded-xl py-1.5 pl-8 pr-3 text-xs text-white focus:outline-none focus:ring-1 focus:ring-brand-primary"
                    >
                    <i data-lucide="search" class="w-3.5 h-3.5 text-white/40 absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-white/80">
                <thead class="bg-white/5 uppercase text-[10px] font-black tracking-wider text-white/50 border-b border-white/10">
                    <tr>
                        <th class="py-3.5 px-4 text-center">MovieId</th>
                        <th class="py-3.5 px-4">Judul Film (*title*)</th>
                        <th class="py-3.5 px-4">Genre Asli (*genres*)</th>
                        <th class="py-3.5 px-4 text-center">Rating Asli ($r$)</th>
                        <th class="py-3.5 px-4 text-center">Rating Normalisasi ($r_{norm}$)</th>
                        <th class="py-3.5 px-4 text-center">Label Kelas ($y$)</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($ratings as $item)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3 px-4 text-center font-mono text-white/50">{{ $item->movieId }}</td>
                            <td class="py-3 px-4 font-bold text-white">{{ $item->title }}</td>
                            <td class="py-3 px-4">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($item->genres_list as $g)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] bg-white/5 text-white/70 border border-white/10">
                                            {{ $g }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-white/10 text-white inline-flex items-center gap-1">
                                    <i data-lucide="star" class="w-3 h-3 fill-amber-400 text-amber-400"></i>
                                    {{ number_format($item->rating, 1) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center font-mono font-bold {{ $item->norm >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ $item->norm >= 0 ? '+' . number_format($item->norm, 2) : number_format($item->norm, 2) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($item->is_relevant)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        C1 (Relevan / Suka)
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                        C0 (Tidak Relevan)
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <form action="{{ route('rekomendasi.hapus', $item->movieId) }}" method="POST" onsubmit="return confirm('Hapus rating film ini?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 bg-white/5 hover:bg-rose-500/20 text-white/60 hover:text-rose-400 rounded-lg transition-all" title="Hapus Rating">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-white/40">
                                Belum ada riwayat rating untuk pengguna ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ratings->hasPages())
            <div class="p-4 border-t border-white/10">
                {{ $ratings->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
