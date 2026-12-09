@extends('layouts.app')

@section('title', 'Masuk SIMPJ')

@section('content')
<div class="max-w-md w-full mx-auto">
    <div class="bg-surface border border-n-200 rounded-[18px] shadow-[var(--shadow-card)] p-6 sm:p-8">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2 rounded-full bg-brand-50 border border-brand-100 px-3 py-1 text-xs font-semibold text-brand-800">
                <x-icon name="book" class="size-3.5 text-brand-700" />
                <span>Buku Log Pembelajaran Digital</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-n-900 tracking-tight pt-1">Masuk ke SIMPJ SMKN 4</h1>
            <p class="text-sm text-n-500 leading-relaxed">
                Khusus Guru, Waka Kurikulum, Kepala Sekolah, dan Administrator untuk pengisian serta pemantauan jurnal pembelajaran.
            </p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
            @csrf

            <x-field label="Email Sekolah / Akun" name="email" :required="true">
                <x-input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@smkn4.sch.id" />
            </x-field>

            <div class="space-y-1.5">
                <label for="password" class="flex items-center gap-1.5 text-xs font-semibold text-n-700">
                    <span>Kata Sandi</span>
                    <span class="text-danger-600" aria-hidden="true">*</span>
                </label>
                <div class="relative">
                    <x-input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" class="pr-12" />
                    <button type="button" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan kata sandi" aria-pressed="false"
                        class="absolute inset-y-0 right-0 min-w-11 inline-flex items-center justify-center text-n-600 hover:text-n-900 cursor-pointer rounded-r-[10px]">
                        <span data-eye-show><x-icon name="eye" class="size-4.5" /></span>
                        <span data-eye-hide class="hidden"><x-icon name="eye-off" class="size-4.5" /></span>
                    </button>
                </div>
                @error('password')
                    <p id="password-error" role="alert" class="text-xs font-medium text-danger-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center gap-2.5 min-h-11 text-sm text-n-700 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-n-400 text-brand-700">
                    <span>Ingat sesi saya</span>
                </label>
            </div>

            <x-button type="submit" variant="primary" class="w-full" icon="lock">
                Masuk ke SIMPJ
            </x-button>
        </form>

        <p class="mt-5 text-xs text-n-500 leading-relaxed">
            Jika akun Anda berstatus nonaktif atau belum terhubung ke data guru, silakan hubungi Administrator sekolah.
        </p>

        @if (app()->environment('local'))
            <details class="mt-5 pt-4 border-t border-n-200 text-xs text-n-600">
                <summary class="cursor-pointer font-semibold text-n-800 hover:text-brand-700 min-h-8 flex items-center">
                    Akun Demo Lokal (password: password)
                </summary>
                <div class="mt-2.5 space-y-1.5 rounded-[10px] bg-n-50 border border-n-200 p-3 font-mono text-[11px]">
                    <div><span class="font-sans font-semibold text-n-700">Admin:</span> admin@smkn4.sch.id</div>
                    <div><span class="font-sans font-semibold text-n-700">Waka Kurikulum:</span> waka@smkn4.sch.id</div>
                    <div><span class="font-sans font-semibold text-n-700">Kepsek:</span> kepsek@smkn4.sch.id</div>
                    <div><span class="font-sans font-semibold text-n-700">Guru:</span> budi@smkn4.sch.id</div>
                    <div><span class="font-sans font-semibold text-n-700">Guru Mapel:</span> siti@smkn4.sch.id</div>
                </div>
            </details>
        @endif
    </div>
</div>
@endsection
