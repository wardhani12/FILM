<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CineMatch — Platform Streaming & Rekomendasi Film Naive Bayes')</title>

    <!-- Google Fonts: Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS v4 Browser CDN -->
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>

    <!-- Custom Theme (CineMatch Dark Mode + Crimson Red) -->
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Outfit', 'Inter', system-ui, sans-serif;
            --color-brand-primary: #e50914;
            --color-brand-secondary: #ff1e27;
            --color-brand-dark: #b80710;
            --color-bg-dark: #080808;
            --color-bg-surface: #121212;
            --color-bg-card: #181818;
            --color-bg-hover: #222222;
        }

        @layer base {
            body {
                background-color: #080808;
                color: #ffffff;
                font-family: 'Outfit', sans-serif;
                -webkit-font-smoothing: antialiased;
                overflow-x: hidden;
            }
        }

        .scrollbar-none::-webkit-scrollbar { display: none; }
        .scrollbar-none { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    <!-- Alpine.js for clean reactive interactivity -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Chart.js for Analytics & Research Benchmark -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- MathJax for Mathematical Transparency (LaTeX Formula) -->
    <script>
        window.MathJax = {
            tex: {
                inlineMath: [['$', '$'], ['\\(', '\\)']],
                displayMath: [['$$', '$$'], ['\\[', '\\]']]
            },
            svg: { fontCache: 'global' }
        };
    </script>
    <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
</head>

<body class="bg-[#080808] text-white antialiased min-h-screen flex flex-col selection:bg-brand-primary selection:text-white" x-data="{ searchOpen: false }">

    <!-- Navbar Component -->
    @include('components.cinematch.navbar', ['searchQuery' => $searchQuery ?? ''])

    <!-- Toast Notification -->
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="fixed bottom-6 right-6 z-50 bg-emerald-600/95 border border-emerald-400 text-white px-5 py-3.5 rounded-2xl shadow-2xl flex items-center gap-3 backdrop-blur-md transition-all">
            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
            <button @click="show = false" class="ml-2 text-white/70 hover:text-white">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="fixed bottom-6 right-6 z-50 bg-rose-600/95 border border-rose-400 text-white px-5 py-3.5 rounded-2xl shadow-2xl flex items-center gap-3 backdrop-blur-md transition-all">
            <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
            <span class="text-sm font-semibold">{{ session('error') }}</span>
            <button @click="show = false" class="ml-2 text-white/70 hover:text-white">&times;</button>
        </div>
    @endif

    <!-- Main Content -->
    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <!-- Global Film Detail & Evaluation Modal -->
    @include('komponen.modal-evaluasi-film')

    <!-- Footer -->
    <footer class="bg-[#060606] border-t border-white/[0.07] pt-14 pb-10 mt-16">
        <div class="container mx-auto px-4 md:px-8 max-w-7xl">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-10 border-b border-white/[0.07]">
                <!-- Brand -->
                <div class="lg:col-span-2 space-y-3.5 max-w-md">
                    <a href="{{ route('cinematch.home') }}" class="inline-flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-brand-primary flex items-center justify-center text-white shadow-lg shadow-brand-primary/30">
                            <i data-lucide="play" class="w-4 h-4 fill-white text-white"></i>
                        </div>
                        <span class="text-xl font-black tracking-tight text-white">CINE<span class="text-brand-primary">MATCH</span></span>
                    </a>
                    <p class="text-xs text-white/50 leading-relaxed">
                        Platform streaming sinema dengan kurasi rekomendasi personal berbasis Content-Based Filtering. Temukan film terbaik sesuai selera genre Anda dengan cepat dan akurat.
                    </p>
                </div>

                <!-- Navigasi -->
                <div>
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-white/80 mb-3.5">Jelajahi</h4>
                    <ul class="space-y-2 text-xs text-white/50">
                        <li><a href="{{ route('cinematch.home') }}" class="hover:text-white transition-colors">Beranda</a></li>
                        <li><a href="{{ route('cinematch.movies') }}" class="hover:text-white transition-colors">Katalog Film</a></li>
                        <li><a href="{{ route('cinematch.rekomendasi') }}" class="hover:text-white transition-colors">Rekomendasi Personal</a></li>
                        <li><a href="{{ route('cinematch.watchlist') }}" class="hover:text-white transition-colors">Daftar Tontonan</a></li>
                    </ul>
                </div>

                <!-- Sistem & Analisis -->
                <div>
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-white/80 mb-3.5">Sistem &amp; Riset</h4>
                    <ul class="space-y-2 text-xs text-white/50">
                        <li><a href="{{ route('cinematch.research') }}" class="hover:text-white transition-colors">Evaluasi &amp; Performa Model</a></li>
                        <li><a href="{{ route('cinematch.admin') }}" class="hover:text-white transition-colors">Panel Pengelola</a></li>
                    </ul>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-white/40">
                <p>&copy; {{ date('Y') }} CineMatch. Seluruh hak cipta dilindungi.</p>
                <span class="flex items-center gap-1.5 text-white/50">
                    <i data-lucide="globe" class="w-3.5 h-3.5"></i>
                    Bahasa Indonesia
                </span>
            </div>
        </div>
    </footer>

    <!-- Init Lucide Icons -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
