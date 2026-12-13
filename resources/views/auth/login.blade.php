@extends('layouts.app')

@section('title', 'Login Pakar / Developer - PadiCheck AI')

@section('content')
    <div class="max-w-md mx-auto py-8">
        <div class="bg-white rounded-[32px] p-8 sm:p-10 shadow-sm border border-gray-200/60 space-y-8">
            <div class="space-y-3 text-center">
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0e0f0c]">Masuk Pengelola</h1>
                <p class="text-xs sm:text-sm text-gray-500 leading-relaxed">
                    Khusus <strong>Admin (Pakar)</strong> dan <strong>Developer</strong>. Petani dapat langsung melakukan
                    diagnosis tanpa perlu login.
                </p>
            </div>

            <form action="{{ route('login.submit') }}" method="POST" class="flex flex-col gap-6">
                @csrf

                <div class="space-y-2">
                    <label for="username" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Username
                    </label>
                    <input type="text" name="username" id="username" value="{{ old('username') }}" required autofocus
                        placeholder="Masukkan username"
                        class="w-full bg-gray-50 border border-gray-300 rounded-2xl px-4 py-3.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none transition-all text-[#0e0f0c]">
                </div>

                <div class="space-y-2">
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Password
                    </label>
                    <input type="password" name="password" id="password" required placeholder="Masukkan password"
                        class="w-full bg-gray-50 border border-gray-300 rounded-2xl px-4 py-3.5 text-sm font-medium focus:ring-2 focus:ring-[#9fe870] focus:border-[#0e0f0c] outline-none transition-all text-[#0e0f0c]">
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full bg-[#0e0f0c] hover:bg-black text-[#9fe870] font-display font-bold px-6 py-3.5 rounded-full text-sm transition-all shadow-lg hover:scale-[1.01]">
                        Masuk ke Sistem
                    </button>
                </div>
            </form>

            <div class="pt-4 border-t border-gray-100 text-center">
                <a href="{{ route('diagnosis.form') }}"
                    class="text-xs font-semibold text-gray-500 hover:text-[#0e0f0c] transition-colors">
                    &larr; Lanjutkan sebagai Petani tanpa login
                </a>
            </div>
        </div>
    </div>
@endsection