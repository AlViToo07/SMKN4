<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Dibatasi (403) — SIMPJ SMKN 4</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page text-n-900 antialiased min-h-screen flex items-center justify-center p-4">
    <main class="max-w-lg w-full bg-surface border border-n-200 rounded-[18px] shadow-[var(--shadow-card)] p-6 sm:p-8 space-y-5 text-center">
        <div class="inline-flex size-14 items-center justify-center rounded-full bg-warn-100 text-warn-800 mx-auto">
            <x-icon name="lock" class="size-7" />
        </div>

        <div class="space-y-2">
            <div class="text-xs font-bold uppercase tracking-wider text-n-500">Kode 403 &bull; Akses Dibatasi</div>
            <h1 class="text-xl sm:text-2xl font-bold text-n-900">Halaman Ini Tidak Tersedia untuk Peran Anda</h1>
            <p class="text-sm text-n-600 leading-relaxed">
                {{ $exception?->getMessage() ?: 'SIMPJ memisahkan kewenangan antara Guru, Waka Kurikulum, Kepala Sekolah, dan Administrator demi menjaga integritas arsip jurnal.' }}
            </p>
        </div>

        @auth
            <div class="rounded-[10px] bg-n-50 border border-n-200 px-4 py-3 text-xs text-n-700">
                Masuk sebagai <strong>{{ auth()->user()->name }}</strong>
                ({{ auth()->user()->getRoleNames()->implode(', ') ?: 'tanpa peran' }})
            </div>
        @endauth

        <div class="flex flex-col sm:flex-row items-center justify-center gap-2.5 pt-2">
            <x-button variant="primary" :href="auth()->check() ? route('dashboard') : route('login')" icon="home" class="w-full sm:w-auto">
                Kembali ke Beranda
            </x-button>
        </div>
    </main>
</body>
</html>
