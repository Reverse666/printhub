<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PrintHub') - Solusi Cetak Cepat & Berkualitas</title>

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a', // Deep Navy Blue (#1E3A8A)
                            950: '#172554',
                        }
                    },
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8fafc;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col text-slate-800 antialiased">
    <!-- Navbar -->
    <header class="bg-white/90 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <a href="{{ session('user.role') === 'admin' ? route('admin.dashboard') : route('catalog.index') }}" class="flex items-center space-x-2 text-brand-900 font-bold text-xl tracking-tight">
                    <span class="w-9 h-9 rounded-xl bg-brand-900 text-white flex items-center justify-center font-extrabold text-lg shadow-sm">P</span>
                    <span>Print<span class="text-brand-600">Hub</span></span>
                </a>

                @if(session()->has('jwt_token'))
                <!-- Navigation Menu Desktop -->
                <nav class="hidden md:flex items-center space-x-1">
                    @if(session('user.role') === 'admin')
                    <a href="{{ route('admin.dashboard') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-brand-50 text-brand-900 font-semibold' : 'text-slate-600 hover:text-brand-900 hover:bg-slate-50' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('admin.orders.index') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('admin.orders.*') ? 'bg-brand-50 text-brand-900 font-semibold' : 'text-slate-600 hover:text-brand-900 hover:bg-slate-50' }}">
                        Kelola Pesanan
                    </a>
                    <a href="{{ route('admin.payments.index') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('admin.payments.*') ? 'bg-brand-50 text-brand-900 font-semibold' : 'text-slate-600 hover:text-brand-900 hover:bg-slate-50' }}">
                        Pembayaran
                    </a>
                    <a href="{{ route('admin.catalog.index') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('admin.catalog.*') ? 'bg-brand-50 text-brand-900 font-semibold' : 'text-slate-600 hover:text-brand-900 hover:bg-slate-50' }}">
                        Katalog
                    </a>
                    <a href="{{ route('admin.stocks.index') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('admin.stocks.*') ? 'bg-brand-50 text-brand-900 font-semibold' : 'text-slate-600 hover:text-brand-900 hover:bg-slate-50' }}">
                        Stok Bahan
                    </a>
                    @else
                    <a href="{{ route('catalog.index') }}" 
                       class="px-4 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('catalog.*') ? 'bg-brand-50 text-brand-900 font-semibold' : 'text-slate-600 hover:text-brand-900 hover:bg-slate-50' }}">
                        Katalog Produk
                    </a>
                    <a href="{{ route('orders.create') }}" 
                       class="px-4 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('orders.create') ? 'bg-brand-50 text-brand-900 font-semibold' : 'text-slate-600 hover:text-brand-900 hover:bg-slate-50' }}">
                        Buat Pesanan
                    </a>
                    <a href="{{ route('orders.index') }}" 
                       class="px-4 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('orders.index') || request()->routeIs('orders.show') ? 'bg-brand-50 text-brand-900 font-semibold' : 'text-slate-600 hover:text-brand-900 hover:bg-slate-50' }}">
                        Pesanan Saya
                    </a>
                    @endif
                </nav>

                <!-- User profile & Logout -->
                <div class="hidden md:flex items-center space-x-3">
                    <div class="flex items-center space-x-2 bg-slate-100/80 px-3 py-1.5 rounded-xl border border-slate-200/60">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-medium text-slate-700">{{ session('user.name') }}</span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-slate-500 hover:text-rose-600 px-3 py-1.5 rounded-xl hover:bg-rose-50 transition-colors">
                            Keluar
                        </button>
                    </form>
                </div>
                @else
                <div class="flex items-center space-x-3">
                    <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 hover:text-brand-900 px-3 py-1.5">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="text-sm font-medium bg-brand-900 text-white px-4 py-2 rounded-xl hover:bg-brand-800 transition shadow-sm">
                        Daftar
                    </a>
                </div>
                @endif
            </div>
        </div>

        @if(session()->has('jwt_token'))
        <!-- Bottom Bar Mobile Nav -->
        <div class="md:hidden border-t border-slate-100 bg-white px-2 py-2 flex justify-around overflow-x-auto">
            @if(session('user.role') === 'admin')
            <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center py-1 px-2 text-[11px] {{ request()->routeIs('admin.dashboard') ? 'text-brand-900 font-semibold' : 'text-slate-500' }}">
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.orders.index') }}" class="flex flex-col items-center py-1 px-2 text-[11px] {{ request()->routeIs('admin.orders.*') ? 'text-brand-900 font-semibold' : 'text-slate-500' }}">
                <span>Pesanan</span>
            </a>
            <a href="{{ route('admin.payments.index') }}" class="flex flex-col items-center py-1 px-2 text-[11px] {{ request()->routeIs('admin.payments.*') ? 'text-brand-900 font-semibold' : 'text-slate-500' }}">
                <span>Bayar</span>
            </a>
            <a href="{{ route('admin.catalog.index') }}" class="flex flex-col items-center py-1 px-2 text-[11px] {{ request()->routeIs('admin.catalog.*') ? 'text-brand-900 font-semibold' : 'text-slate-500' }}">
                <span>Katalog</span>
            </a>
            <a href="{{ route('admin.stocks.index') }}" class="flex flex-col items-center py-1 px-2 text-[11px] {{ request()->routeIs('admin.stocks.*') ? 'text-brand-900 font-semibold' : 'text-slate-500' }}">
                <span>Stok</span>
            </a>
            @else
            <a href="{{ route('catalog.index') }}" class="flex flex-col items-center py-1 text-xs {{ request()->routeIs('catalog.*') ? 'text-brand-900 font-semibold' : 'text-slate-500' }}">
                <span>Katalog</span>
            </a>
            <a href="{{ route('orders.create') }}" class="flex flex-col items-center py-1 text-xs {{ request()->routeIs('orders.create') ? 'text-brand-900 font-semibold' : 'text-slate-500' }}">
                <span>Pesan</span>
            </a>
            <a href="{{ route('orders.index') }}" class="flex flex-col items-center py-1 text-xs {{ request()->routeIs('orders.index') || request()->routeIs('orders.show') ? 'text-brand-900 font-semibold' : 'text-slate-500' }}">
                <span>Pesanan Saya</span>
            </a>
            @endif
            <form action="{{ route('logout') }}" method="POST" class="inline flex flex-col items-center">
                @csrf
                <button type="submit" class="text-[11px] text-rose-600 py-1 px-2">
                    Keluar
                </button>
            </form>
        </div>
        @endif
    </header>

    <!-- Main Content -->
    <main class="flex-grow max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8">
        <!-- Flash Notifications -->
        @if(session('success'))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-sm flex items-center justify-between shadow-sm">
            <div class="flex items-center space-x-2">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">&times;</button>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-sm flex items-center justify-between shadow-sm">
            <div class="flex items-center space-x-2">
                <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900">&times;</button>
        </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-100 py-6 text-center text-xs text-slate-400 mt-auto">
        <p>&copy; {{ date('Y') }} PrintHub. Sistem Informasi Layanan Percetakan.</p>
    </footer>

    @stack('scripts')
</body>
</html>
