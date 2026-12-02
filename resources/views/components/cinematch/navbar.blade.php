@props(['searchQuery' => ''])

@php
    $activeUid = session('active_user_id', auth()->id() ?? 1);
    $authUser = auth()->user() ?? (object)['name' => 'User #' . $activeUid];
@endphp

<header
    x-data="{
        scrolled: false,
        mobileOpen: false,
        genreOpen: false,
        userOpen: false
    }"
    @scroll.window="scrolled = (window.pageYOffset > 40)"
    :class="scrolled ? 'bg-[#080808]/95 backdrop-blur-xl border-b border-white/10 shadow-2xl py-3' : 'bg-gradient-to-b from-black/90 via-black/40 to-transparent py-4 sm:py-5'"
    class="fixed top-0 left-0 right-0 z-40 transition-all duration-300"
>
    <div class="container mx-auto px-4 md:px-8 max-w-7xl flex items-center justify-between gap-6">

        <!-- Left: Brand Logo & Main Nav -->
        <div class="flex items-center gap-8 xl:gap-10">
            <!-- Logo CineMatch -->
            <a href="{{ route('cinematch.home') }}" class="flex items-center gap-2 group flex-shrink-0">
                <div class="w-8 h-8 rounded-xl bg-brand-primary flex items-center justify-center shadow-[0_0_20px_rgba(229,9,20,0.5)] group-hover:scale-105 transition-transform">
                    <i data-lucide="play" class="w-4 h-4 fill-white text-white"></i>
                </div>
                <span class="text-2xl font-black tracking-tight text-white">
                    CINE<span class="text-brand-primary">MATCH</span>
                </span>
            </a>

            <!-- Desktop Nav Links -->
            <nav class="hidden lg:flex items-center gap-6 text-sm font-semibold text-white/80">
                <a href="{{ route('cinematch.home') }}" class="hover:text-brand-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('cinematch.home') ? 'text-white font-extrabold border-b-2 border-brand-primary pb-1' : '' }}">
                    <span>Home</span>
                </a>

                <a href="{{ route('cinematch.movies') }}" class="hover:text-brand-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('cinematch.movies') && !request()->has('genre') ? 'text-white font-extrabold border-b-2 border-brand-primary pb-1' : '' }}">
                    <span>Movies</span>
                </a>

                <!-- Genre Dropdown (17 Kategori Penelitian) -->
                <div class="relative" @click.away="genreOpen = false">
                    <button
                        @click="genreOpen = !genreOpen"
                        class="hover:text-brand-primary transition-colors flex items-center gap-1 cursor-pointer"
                        :class="genreOpen ? 'text-brand-primary' : ''"
                    >
                        <span>Genre</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform" :class="genreOpen ? 'rotate-180' : ''"></i>
                    </button>

                    <div
                        x-show="genreOpen"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                        class="absolute top-full left-0 mt-3 w-64 bg-[#141414] border border-white/10 rounded-2xl p-3 shadow-2xl z-50 grid grid-cols-2 gap-1"
                        style="display: none;"
                    >
                        @foreach(App\Services\NaiveBayesRecommenderService::GENRES as $g)
                            <a
                                href="{{ route('cinematch.movies', ['genre' => $g]) }}"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-white/70 hover:text-white hover:bg-brand-primary/20 hover:border-brand-primary/30 transition-all border border-transparent"
                            >
                                {{ $g }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <a href="{{ route('cinematch.rekomendasi') }}" class="hover:text-brand-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('cinematch.rekomendasi') ? 'text-white font-extrabold border-b-2 border-brand-primary pb-1' : '' }}">
                    <span>Rekomendasi</span>
                </a>

                <a href="{{ route('cinematch.watchlist') }}" class="hover:text-brand-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('cinematch.watchlist') ? 'text-white font-extrabold border-b-2 border-brand-primary pb-1' : '' }}">
                    <span>Watchlist</span>
                </a>
            </nav>
        </div>

        <!-- Right Side: Search Form & User Switcher -->
        <div class="flex items-center gap-3 sm:gap-4">

            <!-- User / Admin Profile Dropdown -->
            @php
                $isAdminPage = request()->is('admin*') || request()->routeIs('cinematch.admin*');
            @endphp

            <!-- Search Form -->
            <div class="relative hidden sm:block">
                <form action="{{ $isAdminPage ? route('cinematch.admin') : route('cinematch.movies') }}" method="GET" class="relative flex items-center">
                    <div class="relative flex items-center">
                        <input
                            type="text"
                            name="q"
                            value="{{ request('q') ?? ($searchQuery ?? '') }}"
                            placeholder="{{ $isAdminPage ? 'Cari di katalog admin...' : 'Cari film atau genre...' }}"
                            class="bg-white/[0.06] border border-white/10 hover:border-white/20 focus:border-brand-primary/70 focus:bg-white/10 rounded-full py-1.5 pl-9 pr-8 text-xs font-medium text-white placeholder-white/40 focus:outline-none w-48 sm:w-56 lg:w-64 transition-all"
                            autocomplete="off"
                        />
                        <button
                            type="submit"
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-white/45 hover:text-white transition-colors cursor-pointer"
                            title="Cari"
                        >
                            <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        </button>
                        @if(request('q'))
                            <a
                                href="{{ $isAdminPage ? route('cinematch.admin') : route('cinematch.movies') }}"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-white/40 hover:text-white transition-colors"
                                title="Hapus pencarian"
                            >
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- User State: Logged In vs Guest (Pendekatan 1: Freemium Catalog Preview) -->
            @auth
                <div class="relative" @click.away="userOpen = false">
                    @if($isAdminPage)
                        <!-- Admin Profile Button -->
                        <button
                            @click="userOpen = !userOpen"
                            class="flex items-center gap-2 bg-brand-primary/10 hover:bg-brand-primary/20 border border-brand-primary/40 px-3.5 py-1.5 rounded-full text-xs font-bold text-white transition-all cursor-pointer shadow-lg shadow-brand-primary/15"
                            title="Menu Administrator"
                        >
                            <div class="w-5 h-5 rounded-full bg-brand-primary flex items-center justify-center text-[10px] font-black text-white">
                                <i data-lucide="shield" class="w-3 h-3 text-white"></i>
                            </div>
                            <span class="font-extrabold tracking-wide">Admin</span>
                            <span class="hidden md:inline px-1.5 py-0.2 rounded text-[9px] font-black uppercase tracking-wider bg-brand-primary text-white">Superadmin</span>
                            <i data-lucide="chevron-down" class="w-3 h-3 text-white/50"></i>
                        </button>

                        <!-- Admin Dropdown Menu -->
                        <div
                            x-show="userOpen"
                            x-transition
                            class="absolute right-0 mt-3 w-72 bg-[#141414] border border-brand-primary/30 rounded-2xl p-4 shadow-2xl z-50 space-y-3"
                            style="display: none;"
                        >
                            <div class="pb-3 border-b border-white/10 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-brand-primary/20 border border-brand-primary/40 flex items-center justify-center text-brand-primary font-black shadow-inner">
                                    <i data-lucide="shield-check" class="w-5 h-5 text-brand-primary"></i>
                                </div>
                                <div>
                                    <span class="text-xs font-black text-white block">Administrator CineMatch</span>
                                    <span class="text-[11px] text-emerald-400 font-bold flex items-center gap-1.5 mt-0.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                        <span>Hak Akses Penuh (Admin)</span>
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-col gap-1 text-xs">
                                <a href="{{ route('cinematch.admin') }}" class="py-2 px-3 rounded-xl bg-brand-primary/15 border border-brand-primary/30 text-white font-bold flex items-center gap-2.5">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4 text-brand-primary"></i>
                                    <span>Dashboard & Manajemen Poster</span>
                                </a>
                                <a href="{{ route('cinematch.movies') }}" class="py-2 px-3 rounded-xl hover:bg-white/5 text-white/80 hover:text-white flex items-center gap-2.5 transition-colors">
                                    <i data-lucide="film" class="w-4 h-4 text-cyan-400"></i>
                                    <span>Katalog Film Publik</span>
                                </a>
                                <a href="{{ route('cinematch.home') }}" class="py-2 px-3 rounded-xl hover:bg-white/5 text-white/80 hover:text-white flex items-center gap-2.5 transition-colors">
                                    <i data-lucide="external-link" class="w-4 h-4 text-amber-400"></i>
                                    <span>Lihat Beranda Website</span>
                                </a>
                                <a href="{{ route('cinematch.research') }}" class="py-2 px-3 rounded-xl hover:bg-white/5 text-white/80 hover:text-white flex items-center gap-2.5 transition-colors">
                                    <i data-lucide="award" class="w-4 h-4 text-purple-400"></i>
                                    <span>Evaluasi Riset & Akurasi</span>
                                </a>

                                <form method="POST" action="{{ route('logout') }}" class="pt-2 mt-1 border-t border-white/10">
                                    @csrf
                                    <button type="submit" class="w-full text-left py-2 px-3 rounded-xl hover:bg-rose-500/15 text-rose-400 hover:text-rose-300 flex items-center gap-2.5 font-bold cursor-pointer transition-colors">
                                        <i data-lucide="log-out" class="w-4 h-4"></i>
                                        <span>Keluar (Logout)</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <!-- Public User Profile Button -->
                        <button
                            @click="userOpen = !userOpen"
                            class="flex items-center gap-2 bg-white/5 hover:bg-white/10 border border-white/10 hover:border-brand-primary/40 px-3 py-1.5 rounded-full text-xs font-bold text-white transition-all cursor-pointer shadow-sm"
                            title="Menu Pengguna"
                        >
                            <div class="w-5 h-5 rounded-full bg-brand-primary flex items-center justify-center text-[10px] font-black text-white">
                                <i data-lucide="user" class="w-3 h-3 text-white"></i>
                            </div>
                            <span class="hidden sm:inline">{{ (Auth::user()?->name && Auth::user()->name !== 'User Test') ? Auth::user()->name : 'Profil Pengguna' }}</span>
                            <i data-lucide="chevron-down" class="w-3 h-3 text-white/50"></i>
                        </button>

                        <!-- Public User Dropdown -->
                        <div
                            x-show="userOpen"
                            x-transition
                            class="absolute right-0 mt-3 w-60 bg-[#121212]/95 backdrop-blur-xl border border-white/10 rounded-2xl p-3.5 shadow-2xl z-50 space-y-2.5"
                            style="display: none;"
                        >
                            <div class="pb-2.5 px-1 border-b border-white/10">
                                <span class="text-xs font-bold text-white block">{{ (Auth::user()?->name && Auth::user()->name !== 'User Test') ? Auth::user()->name : 'Profil Pengguna' }}</span>
                                <span class="text-[11px] text-white/50 block truncate">{{ Auth::user()->email ?? 'Pengguna Aktif' }}</span>
                            </div>

                            <div class="flex flex-col gap-0.5 text-xs">
                                <a href="{{ route('cinematch.watchlist') }}" class="py-2 px-2.5 rounded-xl hover:bg-white/5 text-white/75 hover:text-white flex items-center gap-2.5 transition-colors">
                                    <i data-lucide="bookmark" class="w-3.5 h-3.5 text-white/50"></i>
                                    <span>Watchlist Saya</span>
                                </a>
                                <a href="{{ route('cinematch.rekomendasi') }}" class="py-2 px-2.5 rounded-xl hover:bg-white/5 text-white/75 hover:text-white flex items-center gap-2.5 transition-colors">
                                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-brand-primary"></i>
                                    <span>Rekomendasi Personal</span>
                                </a>
                                <a href="{{ route('cinematch.research') }}" class="py-2 px-2.5 rounded-xl hover:bg-white/5 text-white/75 hover:text-white flex items-center gap-2.5 transition-colors">
                                    <i data-lucide="bar-chart-2" class="w-3.5 h-3.5 text-white/50"></i>
                                    <span>Performa &amp; Evaluasi</span>
                                </a>
                                <a href="{{ route('cinematch.admin') }}" class="py-2 px-2.5 rounded-xl hover:bg-white/5 text-white/75 hover:text-white flex items-center gap-2.5 transition-colors">
                                    <i data-lucide="layout-dashboard" class="w-3.5 h-3.5 text-white/50"></i>
                                    <span>Panel Pengelola</span>
                                </a>

                                <form method="POST" action="{{ route('logout') }}" class="pt-2 mt-1 border-t border-white/10">
                                    @csrf
                                    <button type="submit" class="w-full text-left py-2 px-2.5 rounded-xl hover:bg-rose-500/15 text-rose-400 hover:text-rose-300 flex items-center gap-2.5 font-semibold cursor-pointer transition-colors">
                                        <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <!-- GUEST PRE-LOGIN CONTROLS -->
                <div class="flex items-center gap-2 sm:gap-2.5">
                    <!-- Login Button -->
                    <a
                        href="{{ route('login') }}"
                        class="px-4 py-1.5 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-black rounded-full transition-all shadow-md shadow-brand-primary/25 cursor-pointer flex items-center gap-1.5"
                    >
                        <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                        <span>Masuk</span>
                    </a>

                    <!-- Register Button -->
                    <a
                        href="{{ route('register') }}"
                        class="px-3.5 py-1.5 bg-white/5 hover:bg-white/10 border border-white/10 text-white/80 hover:text-white text-xs font-bold rounded-full transition-all cursor-pointer"
                    >
                        Daftar
                    </a>
                </div>
            @endauth

            <!-- Mobile Menu Toggle -->
            <button
                @click="mobileOpen = !mobileOpen"
                class="p-2 text-white/80 hover:text-white lg:hidden"
            >
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div
        x-show="mobileOpen"
        x-transition
        class="lg:hidden bg-[#0c0c0c] border-b border-white/10 px-6 py-6 space-y-4"
        style="display: none;"
    >
        <!-- Mobile Search Form -->
        <form action="{{ $isAdminPage ? route('cinematch.admin') : route('cinematch.movies') }}" method="GET" class="relative flex items-center">
            <input
                type="text"
                name="q"
                value="{{ request('q') ?? ($searchQuery ?? '') }}"
                placeholder="{{ $isAdminPage ? 'Cari katalog admin...' : 'Search titles, genres...' }}"
                class="w-full bg-white/5 border border-white/10 rounded-full py-2.5 pl-10 pr-20 text-xs font-medium text-white placeholder-white/40 focus:outline-none focus:border-brand-primary"
            />
            <button
                type="submit"
                class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/40 hover:text-brand-primary transition-colors cursor-pointer"
            >
                <i data-lucide="search" class="w-4 h-4"></i>
            </button>
            <button
                type="submit"
                class="absolute right-2 top-1/2 -translate-y-1/2 bg-brand-primary hover:bg-brand-secondary text-white text-[10px] font-bold px-3 py-1.5 rounded-full cursor-pointer transition-all"
            >
                Cari
            </button>
        </form>

        @auth
            <div class="pt-2 pb-2 border-b border-white/10 flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold text-white block">{{ (Auth::user()?->name && Auth::user()->name !== 'User Test') ? Auth::user()->name : 'Profil Pengguna' }}</span>
                    <span class="text-[10px] text-white/50">ID: #{{ $activeUid }} (Pengguna Aktif)</span>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-brand-primary/20 text-brand-primary">Aktif</span>
            </div>
        @else
            <div class="pt-2 pb-3 border-b border-white/10 grid grid-cols-2 gap-2">
                <a href="{{ route('login') }}" class="py-2.5 px-3 bg-brand-primary hover:bg-brand-secondary text-white text-xs font-bold rounded-xl text-center flex items-center justify-center gap-1.5 shadow">
                    <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                    <span>Masuk</span>
                </a>
                <a href="{{ route('register') }}" class="py-2.5 px-3 bg-white/5 hover:bg-white/15 text-white/80 text-xs font-bold rounded-xl text-center border border-white/10">
                    Daftar
                </a>
            </div>
        @endauth

        <a href="{{ route('cinematch.home') }}" class="block text-base font-bold text-white hover:text-brand-primary py-1">Home</a>
        <a href="{{ route('cinematch.movies') }}" class="block text-base font-bold text-white hover:text-brand-primary py-1">Movies</a>
        <a href="{{ route('cinematch.rekomendasi') }}" class="block text-base font-bold text-white hover:text-brand-primary py-1">Rekomendasi</a>
        <a href="{{ route('cinematch.watchlist') }}" class="block text-base font-bold text-white hover:text-brand-primary py-1">Watchlist</a>
        <a href="{{ route('cinematch.research') }}" class="block text-base font-bold text-white hover:text-brand-primary py-1">Evaluasi Riset</a>
        <a href="{{ route('cinematch.admin') }}" class="block text-base font-bold text-white hover:text-brand-primary py-1">Panel Admin</a>

        @auth
            <form method="POST" action="{{ route('logout') }}" class="pt-3 border-t border-white/10">
                @csrf
                <button type="submit" class="w-full text-left text-base font-bold text-rose-400 hover:text-rose-300 py-1 flex items-center gap-2 cursor-pointer">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    <span>Keluar (Logout)</span>
                </button>
            </form>
        @endauth
    </div>
</header>
