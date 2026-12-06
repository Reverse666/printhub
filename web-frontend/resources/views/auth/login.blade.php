@extends('layouts.app')

@section('title', 'Masuk ke PrintHub')

@section('content')
<div class="max-w-md mx-auto my-6">
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-100 shadow-sm">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-slate-800">Selamat Datang</h1>
            <p class="text-xs text-slate-500 mt-1">Masuk untuk memesan cetak dan memantau pesanan Anda</p>
        </div>

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 focus:border-transparent transition"
                       placeholder="nama@email.com">
                @error('email')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Password</label>
                <input type="password" id="password" name="password" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 focus:border-transparent transition"
                       placeholder="••••••••">
                @error('password')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" 
                    class="w-full py-3 bg-brand-900 hover:bg-brand-800 text-white font-medium text-sm rounded-xl transition duration-200 shadow-sm">
                Masuk
            </button>
        </form>

        <div class="mt-6 text-center text-xs text-slate-500">
            Belum punya akun? 
            <a href="{{ route('register') }}" class="text-brand-900 font-semibold hover:underline">Daftar sekarang</a>
        </div>
    </div>
</div>
@endsection
