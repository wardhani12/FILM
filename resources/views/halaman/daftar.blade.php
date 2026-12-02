<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun — CineMatch Platform Rekomendasi Film</title>
    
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

    <!-- Ambient Glow -->
    <div class="absolute -top-32 -right-32 w-96 h-96 bg-brand-primary/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -left-32 w-96 h-96 bg-brand-primary/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10 space-y-6">

        <!-- CineMatch Brand Header -->
        <div class="text-center space-y-2">
            <a href="{{ route('cinematch.home') }}" class="inline-flex items-center gap-2.5 group">
                <div class="w-10 h-10 rounded-xl bg-brand-primary flex items-center justify-center shadow-lg shadow-brand-primary/40 group-hover:scale-105 transition-transform">
                    <i data-lucide="play" class="w-5 h-5 fill-white text-white translate-x-0.5"></i>
                </div>
                <span class="text-2xl font-black tracking-tight text-white uppercase">
                    Cine<span class="text-brand-primary">Match</span>
                </span>
            </a>
            <p class="text-xs text-white/50 max-w-xs mx-auto">
                Buat Akun Baru untuk Memulai Personalisasi Rekomendasi Film Anda
            </p>
        </div>

        <!-- Main Card -->
        <div class="bg-[#121212] border border-white/10 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-5 backdrop-blur-xl">

            <!-- Error Notification -->
            @if($errors->any())
                <div class="p-3.5 bg-red-500/15 border border-red-500/30 rounded-xl text-red-300 text-xs text-center font-medium">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Form -->
            <form method="POST" action="{{ url('/register') }}" class="space-y-4">
                @csrf
                
                <!-- Email Field -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-white/70 block">Alamat Email</label>
                    <div class="relative">
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            class="w-full bg-white/5 border border-white/10 hover:border-white/20 focus:border-brand-primary rounded-xl px-4 py-2.5 text-white placeholder-white/40 text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary transition-all font-medium"
                            required
                        />
                        <i data-lucide="mail" class="w-4 h-4 text-white/30 absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                    </div>
                </div>

                <!-- Password Field -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-white/70 block">Kata Sandi</label>
                    <div class="relative">
                        <input
                            type="password"
                            name="password"
                            placeholder="Minimal 4 karakter"
                            class="w-full bg-white/5 border border-white/10 hover:border-white/20 focus:border-brand-primary rounded-xl px-4 py-2.5 text-white placeholder-white/40 text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary transition-all font-medium"
                            required
                        />
                        <i data-lucide="lock" class="w-4 h-4 text-white/30 absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full bg-brand-primary hover:bg-brand-secondary text-white font-black py-3 px-6 rounded-xl shadow-lg shadow-brand-primary/25 active:scale-98 transition-all tracking-wide uppercase text-xs cursor-pointer"
                    >
                        Daftar Akun Sekarang
                    </button>
                </div>
            </form>

            <!-- Links -->
            <div class="pt-4 border-t border-white/10 flex items-center justify-between text-xs text-white/50">
                <span>Sudah punya akun?</span>
                <a href="{{ route('login') }}" class="text-white hover:text-brand-primary font-bold transition-colors">
                    Masuk ke Akun &rarr;
                </a>
            </div>

        </div>

    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
