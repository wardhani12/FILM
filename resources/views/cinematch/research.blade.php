@extends('layouts.cinematch')

@section('title', 'Research & Model Performance — CineMatch')

@section('content')
<div class="pt-24 pb-20 container mx-auto px-4 md:px-8 max-w-7xl space-y-10">

    <!-- Header Banner -->
    <div class="bg-gradient-to-br from-[#161616] via-[#111111] to-[#0a0a0a] border border-brand-primary/30 rounded-3xl p-6 sm:p-8 shadow-2xl relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-80 h-80 bg-brand-primary/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="space-y-3 relative z-10 max-w-3xl">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-brand-primary text-white shadow-md shadow-brand-primary/30">
                    <i data-lucide="award" class="w-3.5 h-3.5"></i>
                    <span>Research & Model Performance</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-white/70">
                    <span>10-Fold Repeated Cross-Validation &bull; 100 Iterasi</span>
                </span>
            </div>

            <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight">
                Hasil Evaluasi Eksperimen Penelitian
            </h1>

            <p class="text-xs sm:text-sm text-white/75 leading-relaxed">
                Tabel dan visualisasi di bawah ini menampilkan hasil evaluasi empiris naskah publikasi ilmiah jurnal sebagai <strong>data tolak ukur (benchmark offline)</strong> untuk membuktikan keunggulan Content-Based Filtering menggunakan Bernoulli Naive Bayes dibandingkan metode pembanding.
            </p>
        </div>
    </div>

    <!-- METRICS BENCHMARK TABLE (PERSIS NILAI JURNAL PENELITIAN) -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-black text-white flex items-center gap-2">
                <i data-lucide="bar-chart-2" class="w-5 h-5 text-brand-primary"></i>
                <span>Tabel Evaluasi Kinerja Model vs Baseline</span>
            </h2>
            <span class="text-xs text-white/40">10 Repetisi &bull; Rerata &plusmn; Deviasi Standar</span>
        </div>

        <div class="bg-[#121212] border border-white/5 rounded-3xl overflow-hidden shadow-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-white/80">
                    <thead class="bg-[#181818] uppercase text-[10px] font-black text-white/40 border-b border-white/5">
                        <tr>
                            <th class="py-4 px-5">Metrik Evaluasi</th>
                            <th class="py-4 px-5 text-center">Hasil Naive Bayes</th>
                            <th class="py-4 px-5 text-center">Baseline Pembanding</th>
                            <th class="py-4 px-5 text-center">Selisih Relatif</th>
                            <th class="py-4 px-5 text-center">Status Signifikansi</th>
                            <th class="py-4 px-5">Interpretasi Kualitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 font-mono">
                        @foreach($benchmark['metrics'] as $m)
                            <tr class="hover:bg-white/5 transition-colors">
                                <td class="py-4 px-5 font-sans font-bold text-white text-sm">
                                    {{ $m['metric'] }}
                                </td>
                                <td class="py-4 px-5 text-center font-black text-brand-primary text-base">
                                    {{ $m['model_score'] }}
                                </td>
                                <td class="py-4 px-5 text-center font-bold text-white/60">
                                    {{ $m['baseline_str'] ?? number_format($m['baseline'], 3, ',', '.') }}
                                </td>
                                <td class="py-4 px-5 text-center font-extrabold text-emerald-400">
                                    {{ $m['diff'] }}
                                </td>
                                <td class="py-4 px-5 text-center font-sans">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        {{ $m['status'] }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 font-sans text-xs text-white/60 max-w-xs leading-relaxed">
                                    {{ $m['desc'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- CHART.JS VISUAL COMPARISON GRAPH -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-8 bg-[#121212] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-white/5">
                <div>
                    <h3 class="text-base font-black text-white">Visualisasi Perbandingan Model vs Baseline</h3>
                    <p class="text-xs text-white/50">Perbandingan metrik perankingan dan presisi pada Top-5 rekomendasi.</p>
                </div>
                <span class="text-xs text-brand-primary font-bold">Chart.js Live</span>
            </div>

            <div class="h-80 w-full relative">
                <canvas id="benchmarkChart"></canvas>
            </div>
        </div>

        <!-- Research Characteristics Card -->
        <div class="lg:col-span-4 bg-[#121212] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-4 flex flex-col justify-between">
            <div>
                <h3 class="text-base font-black text-white pb-3 border-b border-white/5 flex items-center gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-brand-primary"></i>
                    <span>Karakteristik Profil Penelitian</span>
                </h3>

                <div class="space-y-3 pt-3 text-xs">
                    <div class="flex justify-between py-1.5 border-b border-white/5">
                        <span class="text-white/40">Subjek Profil Uji</span>
                        <span class="text-white font-bold">User ID 1</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-white/5">
                        <span class="text-white/40">Jumlah Transaksi Rating</span>
                        <span class="text-white font-bold">232 Transaksi</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-white/5">
                        <span class="text-white/40">Jumlah Film Unik</span>
                        <span class="text-white font-bold">232 Film</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-white/5">
                        <span class="text-white/40">Rerata Rating Personal</span>
                        <span class="text-brand-primary font-mono font-bold">4.3664</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-white/5">
                        <span class="text-white/40">Kelas Relevan ($F = 1$)</span>
                        <span class="text-emerald-400 font-bold">124 Film ($r_{\text{norm}} > 0$, rating 5)</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-white/5">
                        <span class="text-white/40">Kelas Tidak Relevan ($F = 0$)</span>
                        <span class="text-rose-400 font-bold">108 Film ($r_{\text{norm}} \le 0$)</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-white/5">
                        <span class="text-white/40">Dimensi Vektor Fitur</span>
                        <span class="text-white font-bold">17 Genre Biner</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-white/40">Metode Validasi</span>
                        <span class="text-white font-bold">10-Fold CV (10 Repetisi)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL 3 DARI NASKAH PAPER (CONTOH HASIL RANKING FOLD 1 REPETISI 1) -->
    <div class="space-y-4 pt-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-black text-white">Tabel 3 Naskah Jurnal: Contoh Hasil Ranking Pada Fold Uji Pertama (Repetisi 1)</h3>
                <p class="text-xs text-white/50 mt-0.5">24 film uji dengan 12 film relevan ($\mu_1 = 5{,}00$, $\mu_0 = 3{,}60$ pada data latih fold tersebut). Fold ini termasuk sulit ($\text{Precision@5} = 0{,}2$).</p>
            </div>
        </div>

        <div class="bg-[#121212] border border-white/5 rounded-3xl overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-white/80">
                    <thead class="bg-[#181818] uppercase text-[10px] font-black text-white/40 border-b border-white/5 font-mono">
                        <tr>
                            <th class="py-3.5 px-4 text-center">Peringkat</th>
                            <th class="py-3.5 px-4 text-center">Movie ID</th>
                            <th class="py-3.5 px-4">Judul Film</th>
                            <th class="py-3.5 px-4">Genre</th>
                            <th class="py-3.5 px-4 text-center">P(Relevan | A)</th>
                            <th class="py-3.5 px-4 text-center">r̂</th>
                            <th class="py-3.5 px-4 text-center">Rating</th>
                            <th class="py-3.5 px-4 text-center">Relevan</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 font-mono">
                        @foreach($paperTable6 as $p)
                            <tr class="hover:bg-white/5 transition-colors">
                                <td class="py-3.5 px-4 text-center font-bold text-white">{{ $p['rank'] }}</td>
                                <td class="py-3.5 px-4 text-center font-bold text-cyan-400">{{ $p['movieId'] }}</td>
                                <td class="py-3.5 px-4 font-sans font-bold text-white text-sm">{{ $p['title'] }}</td>
                                <td class="py-3.5 px-4 font-sans text-xs text-white/60">{{ implode(', ', $p['genres']) }}</td>
                                <td class="py-3.5 px-4 text-center font-black text-brand-primary text-sm">{{ number_format($p['paper_prob'], 3, ',', '.') }}</td>
                                <td class="py-3.5 px-4 text-center font-bold text-emerald-400 text-sm">{{ number_format($p['paper_r_hat'] ?? $p['predicted_rating'], 2, ',', '.') }}</td>
                                <td class="py-3.5 px-4 text-center font-bold text-amber-400 text-sm">★ {{ number_format($p['actual_rating'], 0) }}</td>
                                <td class="py-3.5 px-4 text-center font-sans">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $p['is_relevant'] ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' }}">
                                        {{ $p['status_relevansi'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center font-sans">
                                    <a
                                        href="{{ route('cinematch.show', $p['movieId']) }}"
                                        class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-white font-semibold text-[11px] inline-flex items-center gap-1 border border-white/10 transition-all"
                                    >
                                        <span>Lihat Film</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('benchmarkChart');
        if (!ctx) return;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Precision@5', 'Recall@5', 'Recall@10', 'F1@5', 'NDCG@5', 'MAP', 'MAE (Galat)'],
                datasets: [
                    {
                        label: 'Bernoulli Naive Bayes (Tabel 4 Paper)',
                        data: [0.702, 0.285, 0.500, 0.403, 0.713, 0.686, 0.626],
                        backgroundColor: '#e50914',
                        borderColor: '#ff2020',
                        borderWidth: 1,
                        borderRadius: 8,
                    },
                    {
                        label: 'Baseline Pembanding (Acak / Rata-rata)',
                        data: [0.535, 0.216, 0.431, 0.305, 0.535, 0.592, 0.680],
                        backgroundColor: 'rgba(255, 255, 255, 0.2)',
                        borderColor: 'rgba(255, 255, 255, 0.4)',
                        borderWidth: 1,
                        borderRadius: 8,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            color: '#ffffff',
                            font: { family: 'Outfit', size: 12, weight: 'bold' }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#181818',
                        titleColor: '#ffffff',
                        bodyColor: '#e50914',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 10,
                    }
                },
                scales: {
                    x: {
                        ticks: { color: 'rgba(255,255,255,0.7)', font: { family: 'Outfit', weight: 'bold' } },
                        grid: { display: false }
                    },
                    y: {
                        ticks: { color: 'rgba(255,255,255,0.5)', font: { family: 'Outfit' } },
                        grid: { color: 'rgba(255,255,255,0.06)' },
                        min: 0,
                        max: 1.0
                    }
                }
            }
        });
    });
</script>
@endpush
@endsection
