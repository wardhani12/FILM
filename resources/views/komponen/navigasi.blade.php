@props(['user' => null, 'searchQuery' => ''])

@php
    $activeUid = session('active_user_id', auth()->id() ?? 1);
@endphp

<nav id="navbar" class="fixed w-full z-40 transition-all duration-300 bg-bg-dark/95 backdrop-blur-md border-b border-white/10 py-3">
    <div class="container mx-auto px-4 md:px-6 flex items-center justify-between">
        <!-- Brand & Nav Links -->
        <div class="flex items-center gap-7">
            <a href="{{ auth()->check() ? url('/home') : url('/') }}" class="flex items-center gap-2 group">
                <div class="bg-brand-primary p-1.5 rounded-lg group-hover:bg-brand-secondary transition-colors shadow-[0_0_15px_rgba(0,176,255,0.4)]">
                    <i data-lucide="play" class="w-5 h-5 fill-white text-white"></i>
                </div>
                <span class="text-2xl font-black tracking-tighter text-white">MOVIX</span>
            </a>

            <!-- Navigation Links -->
            <div class="hidden lg:flex items-center gap-4 xl:gap-5">
                <a href="{{ auth()->check() ? route('home') : url('/') }}" class="text-xs font-bold text-white/80 hover:text-brand-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('home') || request()->is('/') ? 'text-brand-primary font-black' : '' }}">
                    <i data-lucide="home" class="w-3.5 h-3.5"></i>
                    <span>Beranda</span>
                </a>
                <a href="{{ route('rekomendasi.index') }}" class="text-xs font-bold text-white/80 hover:text-brand-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('rekomendasi.index') ? 'text-brand-primary font-black' : '' }}">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    <span>Rekomendasi CBF</span>
                </a>
                <a href="{{ route('rekomendasi.preferensi') }}" class="text-xs font-bold text-white/80 hover:text-brand-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('rekomendasi.preferensi') ? 'text-brand-primary font-black' : '' }}">
                    <i data-lucide="sliders" class="w-3.5 h-3.5"></i>
                    <span>Preferensi Rating</span>
                </a>
                <a href="{{ route('rekomendasi.evaluasi') }}" class="text-xs font-bold text-white/80 hover:text-brand-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('rekomendasi.evaluasi') ? 'text-brand-primary font-black' : '' }}">
                    <i data-lucide="award" class="w-3.5 h-3.5"></i>
                    <span>Evaluasi Paper</span>
                </a>
            </div>
        </div>

        <!-- Right Side Actions & Evaluation Widget -->
        <div class="flex items-center gap-3">

            <!-- Search Input -->
            <div class="relative hidden sm:block">
                <form action="{{ auth()->check() ? route('home') : url('/') }}" method="GET">
                    <input
                        type="text"
                        name="q"
                        value="{{ $searchQuery }}"
                        placeholder="Cari film / genre..."
                        class="bg-white/5 border border-white/10 rounded-full py-1.5 pl-8 pr-3.5 text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary/50 w-36 sm:w-44 lg:w-52 transition-all text-white placeholder-white/40"
                        autocomplete="off"
                    />
                    <i data-lucide="search" class="w-3.5 h-3.5 text-white/40 absolute left-3 top-1/2 -translate-y-1/2"></i>
                </form>
            </div>

            <!-- WIDGET EVALUASI SISTEM (Sesuai Mockup Pengguna) -->
            <div class="relative" id="nav-eval-dropdown-container">
                <button
                    id="nav-eval-btn"
                    type="button"
                    class="flex items-center gap-1.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white px-3 py-1.5 rounded-full text-xs font-black shadow-md shadow-orange-500/25 transition-all duration-200 active:scale-95 border border-amber-300/30 cursor-pointer"
                    title="Buka Ringkasan Evaluasi Sistem & Perhitungan"
                >
                    <span class="text-sm">📊</span>
                    <span class="tracking-wide hidden xs:inline">Evaluasi Sistem</span>
                    <i data-lucide="chevron-down" id="nav-eval-chevron" class="w-3.5 h-3.5 transition-transform duration-200"></i>
                </button>

                <!-- Floating Dropdown Identik Dengan Gambar Mockup Pengguna -->
                <div
                    id="nav-eval-menu"
                    class="hidden absolute right-0 mt-3 w-72 bg-white text-slate-900 rounded-3xl p-5 shadow-[0_20px_50px_rgba(0,0,0,0.5)] border border-slate-100 z-50 transition-all origin-top-right animate-in fade-in zoom-in-95"
                >
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="text-xl">📊</span>
                            <h4 class="font-black text-slate-900 text-sm tracking-tight">Evaluasi Sistem</h4>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-700 border border-emerald-200">
                            10-Fold CV
                        </span>
                    </div>

                    <!-- Metrics Grid Persis Sesuai Mockup -->
                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2 text-slate-600 font-medium">
                                <span class="text-sm">🎯</span> Precision@5
                            </span>
                            <span class="font-extrabold text-slate-900 text-sm font-mono tracking-tight">0.700</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2 text-slate-600 font-medium">
                                <span class="text-sm">🔄</span> Recall@5
                            </span>
                            <span class="font-extrabold text-slate-900 text-sm font-mono tracking-tight">0.283</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2 text-slate-600 font-medium">
                                <span class="text-sm">📈</span> MAP@5
                            </span>
                            <span class="font-extrabold text-slate-900 text-sm font-mono tracking-tight">0.607</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2 text-slate-600 font-medium">
                                <span class="text-sm">🏆</span> NDCG@5
                            </span>
                            <span class="font-extrabold text-brand-primary text-sm font-mono tracking-tight">0.896</span>
                        </div>
                    </div>

                    <!-- Direct Navigation Links -->
                    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-col gap-2">
                        <a href="{{ route('rekomendasi.evaluasi') }}" class="w-full text-center py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-all shadow-sm flex items-center justify-center gap-1.5">
                            <i data-lucide="award" class="w-3.5 h-3.5 text-cyan-400"></i>
                            <span>Detail Evaluasi Paper &rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Active User Indicator -->
            <a href="{{ route('rekomendasi.index') }}" class="hidden md:flex items-center gap-1.5 bg-white/5 hover:bg-white/10 border border-white/10 px-3 py-1 rounded-full text-xs font-bold text-white/80 transition-colors" title="Subjek Pengguna Aktif (User 1 - 50)">
                <i data-lucide="user" class="w-3.5 h-3.5 text-brand-primary"></i>
                <span>User #{{ $activeUid }}</span>
            </a>

            @auth
                <form action="{{ route('logout') }}" method="POST" class="hidden sm:inline">
                    @csrf
                    <button type="submit" class="flex items-center gap-1.5 bg-white/10 hover:bg-rose-500/20 text-white hover:text-rose-300 px-3 py-1.5 rounded-full text-xs font-bold transition-all border border-white/10">
                        <span>Keluar</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="hidden sm:flex items-center gap-1.5 bg-brand-primary hover:bg-brand-secondary text-white px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shadow-md shadow-brand-primary/30">
                    <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                    <span>Masuk</span>
                </a>
            @endauth

            <button id="mobile-menu-btn" class="p-2 text-white lg:hidden">
                <i data-lucide="menu"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobile-menu" class="hidden lg:hidden bg-bg-dark border-b border-white/10 px-4 py-4 space-y-3">
        <a href="{{ auth()->check() ? route('home') : url('/') }}" class="block text-sm font-bold text-white/80 hover:text-white py-1">
            Beranda
        </a>
        <a href="{{ route('rekomendasi.index') }}" class="block text-sm font-bold text-white/80 hover:text-white py-1">
            Rekomendasi CBF (Naive Bayes)
        </a>
        <a href="{{ route('rekomendasi.preferensi') }}" class="block text-sm font-bold text-white/80 hover:text-white py-1">
            Preferensi Rating Pengguna
        </a>
        <a href="{{ route('rekomendasi.evaluasi') }}" class="block text-sm font-bold text-white/80 hover:text-white py-1">
            Hasil Evaluasi Paper (10-Fold CV)
        </a>

        <!-- Mobile Evaluasi Card Widget -->
        <div class="bg-white text-slate-900 p-4 rounded-2xl shadow-xl space-y-2 mt-2">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <span class="font-black text-xs flex items-center gap-1.5">
                    <span>📊</span> Evaluasi Sistem (10-Fold CV)
                </span>
                <span class="text-[10px] font-mono text-emerald-600 font-bold">Valid</span>
            </div>
            <div class="grid grid-cols-2 gap-2 text-[11px] font-bold">
                <div class="flex justify-between bg-slate-50 p-1.5 rounded-lg">
                    <span class="text-slate-600">🎯 Prec@5:</span>
                    <span class="font-mono text-slate-900 font-black">0.700</span>
                </div>
                <div class="flex justify-between bg-slate-50 p-1.5 rounded-lg">
                    <span class="text-slate-600">🔄 Rec@5:</span>
                    <span class="font-mono text-slate-900 font-black">0.283</span>
                </div>
                <div class="flex justify-between bg-slate-50 p-1.5 rounded-lg">
                    <span class="text-slate-600">📈 MAP@5:</span>
                    <span class="font-mono text-slate-900 font-black">0.607</span>
                </div>
                <div class="flex justify-between bg-slate-50 p-1.5 rounded-lg">
                    <span class="text-slate-600">🏆 NDCG@5:</span>
                    <span class="font-mono text-brand-primary font-black">0.896</span>
                </div>
            </div>
        </div>

        @auth
            <form action="{{ route('logout') }}" method="POST" class="pt-2 border-t border-white/10">
                @csrf
                <button type="submit" class="block text-center w-full bg-white/10 hover:bg-white/20 text-white py-2 rounded-xl text-xs font-bold transition-all border border-white/10">
                    Keluar (User #{{ $activeUid }})
                </button>
            </form>
        @else
            <div class="pt-2 border-t border-white/10">
                <a href="{{ route('login') }}" class="block text-center w-full bg-brand-primary hover:bg-brand-secondary text-white py-2 rounded-xl text-xs font-bold transition-all">
                    Masuk
                </a>
            </div>
        @endauth
    </div>
</nav>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Mobile menu toggle
        const menuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        if (menuBtn && mobileMenu) {
            menuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }

        // Evaluasi Dropdown Toggle in Navbar
        const evalBtn = document.getElementById('nav-eval-btn');
        const evalMenu = document.getElementById('nav-eval-menu');
        const evalChevron = document.getElementById('nav-eval-chevron');

        if (evalBtn && evalMenu) {
            evalBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isHidden = evalMenu.classList.contains('hidden');
                if (isHidden) {
                    evalMenu.classList.remove('hidden');
                    if (evalChevron) evalChevron.classList.add('rotate-180');
                } else {
                    evalMenu.classList.add('hidden');
                    if (evalChevron) evalChevron.classList.remove('rotate-180');
                }
            });

            // Close when clicking outside
            document.addEventListener('click', (e) => {
                const container = document.getElementById('nav-eval-dropdown-container');
                if (container && !container.contains(e.target)) {
                    evalMenu.classList.add('hidden');
                    if (evalChevron) evalChevron.classList.remove('rotate-180');
                }
            });
        }
    });
</script>
@endpush
