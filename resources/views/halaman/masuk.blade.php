<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — CineMatch Platform Rekomendasi Film</title>
    
    <!-- Google Fonts: Outfit & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS v4 Browser CDN -->
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Outfit', 'Inter', system-ui, sans-serif;
            --color-brand-primary: #e50914;
            --color-brand-secondary: #ff1e27;
            --color-brand-dark: #b80710;
        }
    </style>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-[#080808] text-white font-sans antialiased min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

    <!-- Ambient Cinema Background Glow & Backdrop -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-brand-primary/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-brand-primary/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10 space-y-6">

        <!-- CineMatch Brand Header -->
        <div class="text-center space-y-2.5">
            <div class="inline-flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-brand-primary flex items-center justify-center shadow-lg shadow-brand-primary/40">
                    <i data-lucide="play" class="w-5 h-5 fill-white text-white translate-x-0.5"></i>
                </div>
                <span class="text-2xl font-black tracking-tight text-white uppercase">
                    Cine<span class="text-brand-primary">Match</span>
                </span>
            </div>
            <p class="text-xs text-white/50 max-w-xs mx-auto">
                Silakan masuk terlebih dahulu untuk mengakses katalog film dan rekomendasi personal Anda.
            </p>
        </div>

        <!-- Main Card Container -->
        <div class="bg-[#121212] border border-white/10 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6 backdrop-blur-xl">

            <div class="space-y-1">
                <h1 class="text-xl font-black text-white tracking-tight">Masuk ke Akun</h1>
                <p class="text-xs text-white/45">Gunakan User ID atau Email yang terdaftar untuk melanjutkan.</p>
            </div>

            <!-- Error Notification -->
            @if($errors->any())
                <div class="p-3.5 bg-red-500/15 border border-red-500/30 rounded-xl text-red-300 text-xs text-center font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            @if(session('success'))
                <div class="p-3.5 bg-emerald-500/15 border border-emerald-500/30 rounded-xl text-emerald-300 text-xs text-center font-medium">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Form -->
            <form method="POST" action="{{ url('/login') }}" class="space-y-4">
                @csrf

                <!-- User ID Field -->
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-white/75 block">User ID atau Email</label>
                    <div class="relative">
                        <input
                            type="text"
                            name="userId"
                            value="{{ old('userId') }}"
                            placeholder="Contoh: 1 atau user1@example.com"
                            class="w-full bg-white/[0.05] border border-white/10 hover:border-white/20 focus:border-brand-primary rounded-xl px-4 py-3 text-white placeholder-white/35 text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary transition-all font-medium"
                            required
                            autofocus
                        />
                        <i data-lucide="user" class="w-4 h-4 text-white/30 absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                    </div>
                </div>

                <!-- Password Field -->
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-white/75 block">Kata Sandi</label>
                    <div class="relative">
                        <input
                            id="password-input"
                            type="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            class="w-full bg-white/[0.05] border border-white/10 hover:border-white/20 focus:border-brand-primary rounded-xl pl-4 pr-11 py-3 text-white placeholder-white/35 text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary transition-all font-medium"
                            required
                        />
                        <button
                            type="button"
                            onclick="togglePassword()"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-white/40 hover:text-white transition-colors cursor-pointer"
                            title="Tampilkan / Sembunyikan Kata Sandi"
                        >
                            <i id="eye-icon" data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full bg-brand-primary hover:bg-brand-secondary text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-brand-primary/25 transition-all tracking-wide text-xs uppercase cursor-pointer"
                    >
                        Masuk
                    </button>
                </div>
            </form>

            <!-- Register & Home Links -->
            <div class="pt-4 border-t border-white/10 flex items-center justify-between text-xs text-white/50">
                <a href="{{ route('cinematch.home') }}" class="hover:text-white transition-colors font-medium inline-flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Beranda</span>
                </a>
                <a href="{{ route('register') }}" class="text-white hover:text-brand-primary transition-colors font-semibold">
                    Daftar Akun Baru
                </a>
            </div>

        </div>

        <p class="text-center text-[11px] text-white/30">
            &copy; {{ date('Y') }} CineMatch &bull; Platform Rekomendasi Film
        </p>

    </div>

    <script>
        lucide.createIcons();

        function togglePassword() {
            const input = document.getElementById('password-input');
            const icon = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
    </script>
</body>
</html>
