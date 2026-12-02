<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MOVIX - Sistem Rekomendasi Film')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet" />

    <!-- Tailwind CSS v4 CDN -->
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>

    <!-- Custom Theme Configuration (Slate-Teal + Electric Blue + Purple Accent) -->
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
            
            --color-brand-primary: #00b0ff;
            --color-brand-secondary: #0070f3;
            --color-brand-accent: #9333ea;
            --color-bg-dark: #121e25;
            --color-bg-card: #1c2d37;
        }

        @layer base {
            body {
                background-color: #121e25;
                color: #ffffff;
                font-family: 'Inter', sans-serif;
                -webkit-font-smoothing: antialiased;
            }
        }
    </style>

    <!-- GSAP for animations -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>

    <!-- MathJax for rendering Mathematical Formulations in Paper Transparency -->
    <script>
        window.MathJax = {
            tex: {
                inlineMath: [['$', '$'], ['\\(', '\\)']],
                displayMath: [['$$', '$$'], ['\\[', '\\]']]
            },
            svg: {
                fontCache: 'global'
            }
        };
    </script>
    <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
</head>

<body class="bg-[#121e25] text-white antialiased min-h-screen">

    <!-- Include Navbar Component -->
    @include('komponen.navigasi', ['searchQuery' => $searchQuery ?? ''])

    <!-- Main Content -->
    <main id="main-content">
        @yield('content')
    </main>

    <!-- Include Footer Component -->
    @include('komponen.kaki-halaman')

    <!-- Modal Evaluasi & Perhitungan Film (Global) -->
    @include('komponen.modal-evaluasi-film')

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        lucide.createIcons();
        if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
            gsap.registerPlugin(ScrollTrigger);
        }
    </script>
    
    @stack('scripts')
</body>

</html>
