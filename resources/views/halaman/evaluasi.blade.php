@extends('kerangka.app')

@section('title', 'MOVIX - Hasil Evaluasi Kinerja Model (10-Fold Repeated CV)')

@section('content')
<div class="container mx-auto px-4 md:px-6 py-8 pt-24 space-y-8 max-w-7xl">

    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 pb-4 border-b border-white/10">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-brand-primary/20 text-brand-primary border border-brand-primary/30 flex items-center gap-1.5">
                    <i data-lucide="award" class="w-3.5 h-3.5"></i>
                    Evaluasi Kinerja Model Empiris
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/10 text-white/70">
                    Tabel 4 &amp; Tabel 3 Naskah Publikasi RABIT (Vol. 11 No. 1, Jan 2026)
                </span>
            </div>
            <h1 class="text-3xl md:text-4xl font-black text-white tracking-tight">
                Validasi Silang Berulang (*Stratified 10-Fold Repeated CV*)
            </h1>
            <p class="text-sm md:text-base text-white/60 mt-1 max-w-3xl">
                Pengujian statistik dieksekusi menggunakan protokol validasi silang berstrata 10-fold yang diulang 10 kali (total 100 iterasi pengujian) untuk memastikan model terhindar dari bias partisi dan membuktikan keunggulan terhadap pembanding acak (*Random Ranking Baseline*).
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('rekomendasi.index') }}" class="px-4 py-2.5 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-bold rounded-xl transition-all shadow-lg shadow-brand-primary/25 flex items-center gap-2">
                <i data-lucide="sliders" class="w-4 h-4"></i>
                <span>Coba Rekomendasi</span>
            </a>
        </div>
    </div>

    <!-- Highlights Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
        @foreach($metrics as $m)
            <div class="bg-bg-card border border-white/10 hover:border-brand-primary/30 rounded-2xl p-5 relative overflow-hidden transition-all group">
                <div class="text-[10px] font-black uppercase tracking-wider text-white/50">{{ $m['acronym'] }}</div>
                <div class="text-2xl font-black text-white mt-1 group-hover:text-brand-primary transition-colors">
                    {{ explode(' ', $m['model_score'])[0] }}
                </div>
                <div class="text-[10px] text-white/40 mt-0.5">{{ $m['model_score'] }}</div>
                <div class="mt-3 pt-3 border-t border-white/10 flex items-center justify-between text-[11px]">
                    <span class="text-white/50">Baseline: {{ explode(' ', $m['baseline'])[0] }}</span>
                    <span class="font-bold text-emerald-400">{{ $m['diff'] }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Main Comparison Table (Tabel 4 Paper) -->
    <div class="bg-bg-card border border-white/10 rounded-2xl overflow-hidden shadow-xl">
        <div class="p-6 border-b border-white/10">
            <h2 class="text-xl font-extrabold text-white flex items-center gap-2">
                <i data-lucide="bar-chart-3" class="w-5 h-5 text-brand-primary"></i>
                TABEL 4. Hasil Evaluasi Rata-Rata &plusmn; Simpangan Baku Antarfold (n = 100, Definisi Relevan r &ge; 5)
            </h2>
            <p class="text-xs text-white/50 mt-1">
                Perbandingan kinerja algoritma Naive Bayes Bernoulli terhadap baseline ranking acak (200 permutasi/fold) dan prediktor rata-rata dari 10 pengulangan 10-fold cross-validation.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-white/80">
                <thead class="bg-white/5 uppercase text-[10px] font-black text-white/50 border-b border-white/10">
                    <tr>
                        <th class="py-3.5 px-5">Metrik Evaluasi</th>
                        <th class="py-3.5 px-5 text-center">Model Naive Bayes ($\text{Mean} \pm \text{Std}$)</th>
                        <th class="py-3.5 px-5 text-center">Nilai Pembanding Baseline</th>
                        <th class="py-3.5 px-5 text-center">Selisih Relatif</th>
                        <th class="py-3.5 px-5">Interpretasi Kinerja</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @foreach($metrics as $m)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-4 px-5">
                                <div class="font-extrabold text-white text-sm">{{ $m['name'] }}</div>
                                <div class="text-[11px] text-white/50 mt-0.5">{{ $m['desc'] }}</div>
                            </td>
                            <td class="py-4 px-5 text-center font-mono text-sm font-black text-brand-primary whitespace-nowrap">
                                {{ $m['model_score'] }}
                            </td>
                            <td class="py-4 px-5 text-center font-mono text-xs text-white/70 whitespace-nowrap">
                                {{ $m['baseline'] }} <span class="text-[10px] text-white/40 block">({{ $m['comparison'] }})</span>
                            </td>
                            <td class="py-4 px-5 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-xs font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    {{ $m['diff'] }}
                                </span>
                            </td>
                            <td class="py-4 px-5 font-bold text-white/80">
                                {{ $m['status'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TABEL 3: Contoh Hasil Ranking Pada Fold Uji Pertama (Repetisi 1) -->
    <div class="bg-bg-card border border-cyan-500/30 rounded-3xl overflow-hidden shadow-2xl p-6 md:p-8 space-y-4">
        <div class="border-b border-slate-700/60 pb-4 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 mb-2">
                    <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                    Sampel Validasi Data Uji Naskah Publikasi
                </span>
                <h2 class="text-xl md:text-2xl font-extrabold text-white flex items-center gap-2">
                    TABEL 3. Contoh Hasil Ranking Pada Fold Uji Pertama (Repetisi 1)
                </h2>
                <p class="text-xs text-slate-400 mt-1 max-w-3xl">
                    Diuji pada 24 film data uji (*Holdout Test Set*) dengan 12 film relevan dari <strong>User 1 (Benchmark Paper)</strong> ($\bar{r}_u = 4{,}37$, $\mu_1 = 5{,}00$, $\mu_0 = 3{,}60$).
                </p>
            </div>
            <a href="{{ route('rekomendasi.index', ['mode' => 'paper_fold1']) }}" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white text-xs font-bold transition-all shadow-lg shadow-cyan-500/20 flex items-center gap-2 flex-shrink-0">
                <i data-lucide="compass" class="w-4 h-4"></i>
                <span>Buka Mode Paper di Dasbor</span>
            </a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-800">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-900/90 uppercase text-[10px] font-black text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4 text-center">Peringkat</th>
                        <th class="py-3 px-4 text-center">movieId</th>
                        <th class="py-3 px-4">Judul Film</th>
                        <th class="py-3 px-4">Genre</th>
                        <th class="py-3 px-4 text-center">P(Relevan | A)</th>
                        <th class="py-3 px-4 text-center">Estimasi ($\hat{r}$)</th>
                        <th class="py-3 px-4 text-center">Rating ($r$)</th>
                        <th class="py-3 px-4 text-center">Relevan</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80 bg-slate-950/60 font-mono">
                    @foreach($paperTable6 as $p)
                        <tr class="hover:bg-cyan-500/10 transition-colors">
                            <td class="py-3.5 px-4 text-center font-bold text-white text-sm">
                                <span class="px-2 h-6 rounded-lg bg-slate-800 inline-flex items-center justify-center border border-slate-700">
                                    {{ $p['rank'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-cyan-400">{{ $p['movieId'] }}</td>
                            <td class="py-3.5 px-4 font-sans font-extrabold text-white text-sm">{{ $p['title'] }}</td>
                            <td class="py-3.5 px-4 font-sans text-xs text-slate-300">{{ implode(', ', $p['genres']) }}</td>
                            <td class="py-3.5 px-4 text-center font-black text-cyan-300 text-sm">
                                {{ number_format($p['paper_prob'], 3, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-amber-300 text-sm">
                                {{ number_format($p['paper_r_hat'] ?? $p['predicted_rating'], 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-emerald-400 text-sm">
                                {{ number_format($p['actual_rating'], 0) }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-sans">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $p['is_relevant'] ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30' }}">
                                    {{ $p['status_relevansi'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-sans">
                                <a href="{{ route('cinematch.show', $p['movieId']) }}" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] font-bold inline-flex items-center gap-1.5 transition-all">
                                    <span>Lihat Film</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 text-[11px] text-slate-400 leading-snug space-y-1">
            <p><strong class="text-slate-300 font-semibold">ℹ Keterangan Penjelasan Tabel 3:</strong></p>
            <p>&bull; <strong>Estimasi Rating ($\hat{r}$):</strong> Dihitung dengan Persamaan (6), $\hat{r}(\mathbf{A}) = \mu_0 + P(\text{Relevan} \mid \mathbf{A}) \cdot (\mu_1 - \mu_0)$ dengan $\mu_1 = 5{,}00$ dan $\mu_0 = 3{,}60$ pada data latih fold 1.</p>
            <p>&bull; <strong>Skor Identik &amp; Presisi Fold 1:</strong> <em>Kiss the Girls</em> &amp; <em>Wild Things</em> mendapat skor identik (0,800) serta baris 5–7 (<em>Swingers, Ed Wood, That Thing You Do!</em>) mendapat skor identik (0,679) karena kombinasi genrenya sama. Fold ini termasuk sulit ($\text{Precision@5} = 0{,}2$), sementara rata-rata keseluruhan 100 fold mencapai $\text{Precision@5} = 0{,}702$.</p>
        </div>
    </div>

    <!-- Methodology Details Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-bg-card border border-white/10 rounded-2xl p-6 space-y-3">
            <h3 class="text-base font-extrabold text-white flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-brand-primary"></i>
                Stabilitas Antar Pengulangan (10 Repetisi)
            </h3>
            <p class="text-xs text-white/70 leading-relaxed">
                Rata-rata per repetisi menunjukkan hasil yang stabil: Precision@5 berkisar antara 0,660–0,760 (std 0,030), MAP antara 0,664–0,711 (std 0,014), dan MAE antara 0,619–0,638 (std 0,006), turun 7,9% dibanding prediktor rata-rata (0,680).
            </p>
        </div>

        <div class="bg-bg-card border border-white/10 rounded-2xl p-6 space-y-3">
            <h3 class="text-base font-extrabold text-white flex items-center gap-2">
                <i data-lucide="layers" class="w-4 h-4 text-emerald-400"></i>
                Efektivitas Pemeringkatan Top-K (Uji Wilcoxon)
            </h3>
            <p class="text-xs text-white/70 leading-relaxed">
                Uji Wilcoxon signed-rank berpasangan pada 100 fold membuktikan peningkatan signifikan dibandingkan ranking acak: Precision@5 sebesar <strong class="text-emerald-400">+0,167 (p &lt; 0,001)</strong>, NDCG@5 sebesar <strong class="text-emerald-400">+0,178 (p &lt; 0,001)</strong>, dan MAP sebesar <strong class="text-emerald-400">+0,094 (p &lt; 0,001)</strong>.
            </p>
        </div>
    </div>

</div>
@endsection
