<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Dibatasi (403) — DigiKBM</title>
    <script>
        try {
            if (localStorage.getItem('simpj_text_scale') === 'large') {
                document.documentElement.classList.add('text-scale-large');
            }
            if (localStorage.getItem('simpj_theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page text-n-900 antialiased min-h-screen flex items-center justify-center p-4">
    <main class="max-w-lg w-full bg-surface border border-n-200 rounded-[18px] shadow-[var(--shadow-card)] p-6 sm:p-8 space-y-5 text-center">
        <div class="inline-flex size-16 items-center justify-center rounded-full bg-warn-100 text-warn-800 mx-auto">
            <x-icon name="lock" class="size-8" />
        </div>

        @php
            $rawMsg = trim((string) ($exception?->getMessage() ?? ''));
            $isEnglishRoleMsg = $rawMsg === ''
                || str_starts_with($rawMsg, 'User does not')
                || str_starts_with($rawMsg, 'User is not')
                || $rawMsg === 'This action is unauthorized.';
            $friendlyMsg = $isEnglishRoleMsg
                ? 'Akun Anda tidak memiliki peran yang berwenang untuk membuka halaman ini. DigiKBM memisahkan kewenangan antara Guru, Waka Kurikulum, Kepala Sekolah, dan Administrator demi menjaga integritas arsip jurnal.'
                : $rawMsg;
        @endphp

        <div class="space-y-2.5">
            <div class="text-sm font-bold text-n-600">Kode 403 &bull; Akses Dibatasi</div>
            <h1 class="text-[1.75rem] font-bold text-n-900 leading-tight">Halaman Ini Tidak Tersedia untuk Peran Anda</h1>
            <p class="text-base text-n-700 leading-relaxed">
                {{ $friendlyMsg }}
            </p>
        </div>

        @auth
            <div class="rounded-[10px] bg-n-50 border border-n-200 px-4 py-3 text-sm text-n-800">
                Masuk sebagai <strong>{{ auth()->user()->name }}</strong>
                ({{ auth()->user()->getRoleNames()->implode(', ') ?: 'tanpa peran' }})
            </div>
        @endauth

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
            <x-button variant="primary" :href="auth()->check() ? route('dashboard') : route('login')" icon="home" class="w-full sm:w-auto">
                Kembali ke Beranda
            </x-button>
        </div>
    </main>
</body>
</html>
