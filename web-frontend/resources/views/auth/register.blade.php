@extends('layouts.app')

@section('title', 'Daftar Akun Baru')

@section('content')
<div class="max-w-md mx-auto my-6">
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-100 shadow-sm">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-slate-800">Daftar Akun</h1>
            <p class="text-xs text-slate-500 mt-1">Buat akun untuk mulai memesan layanan cetak</p>
        </div>

        <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Nama Lengkap</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 focus:border-transparent transition"
                       placeholder="Contoh: Budi Santoso">
                @error('name')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 focus:border-transparent transition"
                       placeholder="nama@email.com">
                @error('email')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="no_hp" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">No. WhatsApp / HP</label>
                <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 focus:border-transparent transition"
                       placeholder="081234567890">
                @error('no_hp')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Password</label>
                <input type="password" id="password" name="password" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 focus:border-transparent transition"
                       placeholder="Minimal 6 karakter">
                @error('password')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Konfirmasi Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-900 focus:border-transparent transition"
                       placeholder="Ulangi password">
            </div>

            <button type="submit" 
                    class="w-full py-3 bg-brand-900 hover:bg-brand-800 text-white font-medium text-sm rounded-xl transition duration-200 shadow-sm">
                Daftar Sekarang
            </button>
        </form>

        <div class="mt-6 text-center text-xs text-slate-500">
            Sudah memiliki akun? 
            <a href="{{ route('login') }}" class="text-brand-900 font-semibold hover:underline">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection
