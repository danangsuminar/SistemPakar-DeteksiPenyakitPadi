<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'PadiCheck - Sistem Pakar Deteksi Penyakit Padi Fuzzy Mamdani')</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind / Vite -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <!-- Fallback CDN untuk kemudahan preview jika bundler belum dijalankan -->
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            wise: {
                                green: '#9fe870',
                                dark: '#0e0f0c',
                                neutral: '#e8ebe6',
                                card: '#f5f7f3'
                            }
                        },
                        fontFamily: {
                            sans: ['Plus Jakarta Sans', 'sans-serif'],
                            display: ['Outfit', 'sans-serif'],
                        }
                    }
                }
            }
        </script>
    @endif
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #e8ebe6;
            color: #0e0f0c;
        }
        h1, h2, h3, h4, .font-display {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#e8ebe6] text-[#0e0f0c] selection:bg-[#9fe870] selection:text-[#0e0f0c]">

    <!-- Navbar -->
    <header class="sticky top-0 z-50 bg-[#0e0f0c]/90 backdrop-blur-md text-white border-b border-white/10 px-4 py-4 sm:px-8">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-2xl bg-[#9fe870] flex items-center justify-center text-[#0e0f0c] font-display font-extrabold text-xl shadow-lg shadow-[#9fe870]/20 group-hover:scale-105 transition-transform">
                    🌾
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-8 font-medium text-sm">
                <a href="{{ route('home') }}" class="hover:text-[#9fe870] transition-colors {{ request()->routeIs('home') ? 'text-[#9fe870] font-semibold' : 'text-gray-300' }}">Beranda</a>
                <a href="{{ route('diagnosis.form') }}" class="hover:text-[#9fe870] transition-colors {{ request()->routeIs('diagnosis.form', 'diagnosis.show', 'diagnosis.details') ? 'text-[#9fe870] font-semibold' : 'text-gray-300' }}">Diagnosis Penyakit</a>
                <a href="{{ route('diagnosis.history') }}" class="hover:text-[#9fe870] transition-colors {{ request()->routeIs('diagnosis.history') ? 'text-[#9fe870] font-semibold' : 'text-gray-300' }}">Riwayat & Laporan</a>
                @auth
                    @if (auth()->user()->canManageKnowledgeBase())
                        <a href="{{ route('admin.knowledge-base.index') }}" class="hover:text-[#9fe870] transition-colors {{ request()->routeIs('admin.knowledge-base.*') ? 'text-[#9fe870] font-semibold' : 'text-gray-300' }}">Kelola Data</a>
                    @endif
                @endauth
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <span class="hidden sm:inline-flex items-center px-3 py-1 rounded-full bg-white/10 text-[#9fe870] text-xs font-display font-bold uppercase tracking-wider">
                        {{ auth()->user()->isDeveloper() ? 'Developer' : 'Admin' }}
                    </span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 bg-white/10 hover:bg-white/20 text-white font-display font-semibold px-4 py-2 rounded-full text-xs sm:text-sm transition-all">
                            <span>Logout</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 bg-white/10 hover:bg-white/20 text-white font-display font-semibold px-4 py-2 rounded-full text-xs sm:text-sm transition-all">
                        <span>Login</span>
                    </a>
                @endauth
                <a href="{{ route('diagnosis.form') }}" class="inline-flex items-center gap-2 bg-[#9fe870] hover:bg-[#8ddb5d] text-[#0e0f0c] font-display font-bold px-5 py-2.5 rounded-full text-sm transition-all shadow-md shadow-[#9fe870]/20 hover:shadow-lg hover:shadow-[#9fe870]/30 hover:-translate-y-0.5">
                    <span>Mulai Diagnosis</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
            </div>
        </div>
    </header>

    <!-- Alert Success/Error -->
    <div class="max-w-7xl mx-auto px-4 sm:px-8 w-full mt-4">
        @if (session('success'))
            <div class="bg-[#0e0f0c] text-white p-4 rounded-2xl border-l-4 border-[#9fe870] flex items-center justify-between shadow-lg mb-4 animate-fade-in">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full bg-[#9fe870] text-[#0e0f0c] flex items-center justify-center font-bold">✓</span>
                    <p class="text-sm font-medium">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-600 text-white p-4 rounded-2xl flex items-center justify-between shadow-lg mb-4 animate-fade-in">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full bg-white text-red-600 flex items-center justify-center font-bold">!</span>
                    <div>
                        <p class="text-sm font-bold">Periksa Kembali Input Anda:</p>
                        <ul class="text-xs list-disc list-inside mt-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-grow py-6 px-4 sm:px-8 max-w-7xl mx-auto w-full">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-[#0e0f0c] text-white py-12 px-4 sm:px-8 mt-16 border-t border-white/10">
        <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="md:col-span-2 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-[#9fe870] flex items-center justify-center text-[#0e0f0c] font-display font-bold text-lg">🌾</div>
                    <span class="font-display font-bold text-lg">Deteksi Penyakit Padi</span></span>
                </div>
                <p class="text-gray-400 text-sm max-w-sm leading-relaxed">
                    Sistem Pakar cerdas berbantuan kecerdasan buatan berbasis logika Fuzzy Mamdani untuk mendeteksi dini penyakit tanaman padi dan memberikan rekomendasi penanganan akurat bagi petani Indonesia.
                </p>
            </div>
            <div>
                <h4 class="font-display font-semibold text-[#9fe870] text-sm uppercase tracking-wider mb-4">Navigasi</h4>
                <ul class="space-y-2 text-sm text-gray-300">
                    <li><a href="{{ route('home') }}" class="hover:text-[#9fe870] transition-colors">Beranda</a></li>
                    <li><a href="{{ route('diagnosis.form') }}" class="hover:text-[#9fe870] transition-colors">Diagnosis Baru</a></li>
                    <li><a href="{{ route('diagnosis.history') }}" class="hover:text-[#9fe870] transition-colors">Riwayat Diagnosis</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-display font-semibold text-[#9fe870] text-sm uppercase tracking-wider mb-4">Metode AI</h4>
                <p class="text-xs text-gray-400 leading-relaxed">
                    Menggunakan 18 Rule Base inferensi Mamdani, agregasi MAX, dan defuzzifikasi Center of Gravity (COG) pada 6 kelas penyakit padi (Kresek, Blas, Brown Spot, Tungro, Sheath Blight, Bakanae).
                </p>
            </div>
        </div>
        <div class="max-w-7xl mx-auto mt-10 pt-6 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-500 gap-4">
            <p>&copy; {{ date('Y') }} PadiCheck AI. All rights reserved.</p>
            <p class="flex items-center gap-1">Dibuat dengan <span class="text-[#9fe870]">♥</span> untuk Ketahanan Pangan Indonesia</p>
        </div>
    </footer>

</body>
</html>
