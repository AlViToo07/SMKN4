@extends('layouts.app')

@section('title', 'Masuk DigiKBM')

@php($bgList = ($loginBackgrounds ?? collect())->values())

@if ($bgList->isNotEmpty())
    @section('guest_background')
        <div id="login-bg-carousel" data-login-carousel data-interval="3000" aria-hidden="true"
            class="fixed inset-0 z-0 overflow-hidden bg-slate-950 pointer-events-none select-none">
            @foreach ($bgList as $idx => $bg)
                <div data-carousel-slide="{{ $idx }}"
                    class="absolute inset-0 motion-safe:transition-opacity motion-safe:duration-700 ease-in-out {{ $idx === 0 ? 'opacity-100' : 'opacity-0' }}">
                    <img src="{{ $bg->imageUrl() }}" alt="" class="h-full w-full object-cover object-center">
                </div>
            @endforeach
            {{-- Lapisan gelap lembut agar kartu login & teks tetap kontras tinggi di mode terang maupun gelap --}}
            <div class="absolute inset-0 bg-slate-950/45 dark:bg-slate-950/70"></div>
        </div>
    @endsection
@endif

@section('content')
<div class="max-w-md w-full mx-auto">
    <div class="{{ $bgList->isNotEmpty() ? 'bg-surface/95 backdrop-blur-md shadow-[var(--shadow-elevated)]' : 'bg-surface shadow-[var(--shadow-card)]' }} border border-n-200 rounded-[var(--radius-modal)] p-6 sm:p-8">
        <div class="flex items-center gap-3.5 pb-5">
            <img src="{{ asset('images/logo-smkn4.png') }}" alt="Logo SMK Negeri 4 Malang" width="48" height="64" class="h-16 w-auto max-w-12 object-contain shrink-0">
            <div class="leading-tight">
                <div class="font-display text-lg font-bold text-n-900">DigiKBM</div>
                <div class="text-sm text-n-600">Digitalisasi Kegiatan Belajar Mengajar</div>
            </div>
        </div>
        <div class="brand-strip mb-6" aria-hidden="true"><span></span><span></span><span></span></div>

        <div class="space-y-2">
            <div class="inline-flex items-center gap-2 rounded-full bg-brand-50 border border-brand-200 px-3.5 py-1 text-sm font-semibold text-brand-900">
                <x-icon name="book" class="size-4 text-brand-700" />
                <span>Buku Log Pembelajaran Digital</span>
            </div>
            <h1 class="text-[1.75rem] sm:text-[2rem] font-bold text-n-900 leading-tight tracking-tight pt-1">Masuk ke DigiKBM</h1>
            <p class="text-base text-n-600 leading-relaxed">
                Khusus Guru, Waka Kurikulum, Kepala Sekolah, dan Administrator untuk pengisian serta pemantauan jurnal pembelajaran.
            </p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-5">
            @csrf

            <x-field label="Email Sekolah / Akun" name="email" :required="true">
                <x-input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@smkn4.sch.id" />
            </x-field>

            <div class="space-y-2">
                <label for="password" class="flex items-center gap-1.5 text-[0.9375rem] font-semibold text-n-800">
                    <span>Kata Sandi</span>
                    <span class="text-danger-600 font-bold" aria-hidden="true">*</span>
                </label>
                <div class="relative">
                    <x-input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" class="pr-14" />
                    <button type="button" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan kata sandi" aria-pressed="false"
                        class="absolute inset-y-0 right-0 min-w-12 inline-flex items-center justify-center text-n-700 hover:text-n-900 cursor-pointer rounded-r-[10px]">
                        <span data-eye-show><x-icon name="eye" class="size-5" /></span>
                        <span data-eye-hide class="hidden"><x-icon name="eye-off" class="size-5" /></span>
                    </button>
                </div>
                @error('password')
                    <p id="password-error" role="alert" class="text-sm font-semibold text-danger-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2.5 min-h-12 text-base text-n-800 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="size-5 rounded border-n-400 text-brand-700">
                    <span>Ingat sesi saya</span>
                </label>
            </div>

            <x-button type="submit" variant="primary" class="w-full" icon="lock">
                Masuk ke DigiKBM
            </x-button>
        </form>

        <p class="mt-5 text-sm text-n-600 leading-relaxed">
            Lupa kata sandi atau akun berstatus nonaktif/belum terhubung? Silakan hubungi <strong>Administrator sekolah</strong> untuk reset kata sandi atau aktivasi akun.
        </p>

        @if (app()->environment('local'))
            <details class="mt-5 pt-4 border-t border-n-200 text-sm text-n-700">
                <summary class="cursor-pointer font-semibold text-n-900 hover:text-brand-700 min-h-11 flex items-center">
                    Akun Demo Lokal (kata sandi: password)
                </summary>
                <div class="mt-2.5 space-y-2 rounded-[10px] bg-n-50 border border-n-200 p-3.5 font-mono text-sm">
                    <div><span class="font-sans font-semibold text-n-800">Admin:</span> admin@smkn4.sch.id</div>
                    <div><span class="font-sans font-semibold text-n-800">Waka Kurikulum:</span> waka@smkn4.sch.id</div>
                    <div><span class="font-sans font-semibold text-n-800">Kepsek:</span> kepsek@smkn4.sch.id</div>
                    <div><span class="font-sans font-semibold text-n-800">Guru:</span> budi@smkn4.sch.id</div>
                    <div><span class="font-sans font-semibold text-n-800">Guru Mapel:</span> siti@smkn4.sch.id</div>
                </div>
            </details>
        @endif
    </div>

    @if ($bgList->count() > 1)
        <div class="mt-4 flex flex-col items-center gap-2 text-center" aria-label="Indikator galeri latar halaman masuk">
            <div class="inline-flex items-center gap-2 rounded-full bg-slate-950/75 backdrop-blur-sm px-3.5 py-2 border border-white/15">
                @foreach ($bgList as $idx => $bg)
                    <button type="button"
                        data-carousel-dot="{{ $idx }}"
                        data-slide-title="{{ $bg->title ?: '' }}"
                        aria-label="Tampilkan latar {{ $idx + 1 }}"
                        aria-current="{{ $idx === 0 ? 'true' : 'false' }}"
                        class="h-2.5 rounded-full transition-all duration-300 cursor-pointer {{ $idx === 0 ? 'w-6 bg-white' : 'w-2.5 bg-white/50 hover:bg-white/80' }}"></button>
                @endforeach
            </div>
            <span data-carousel-caption class="text-xs font-medium text-white drop-shadow-sm">
                {{ $bgList->first()?->title ? $bgList->first()->title . ' (1/' . $bgList->count() . ')' : 'Foto 1 dari ' . $bgList->count() }}
            </span>
        </div>
    @endif
</div>
@endsection
