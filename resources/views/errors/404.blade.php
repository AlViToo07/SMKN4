<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman Tidak Ditemukan (404) — DigiKBM</title>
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
        <div class="inline-flex size-16 items-center justify-center rounded-full bg-n-100 text-n-800 mx-auto">
            <x-icon name="search" class="size-8" />
        </div>

        <div class="space-y-2.5">
            <div class="text-sm font-bold text-n-600">Kode 404 &bull; Halaman Tidak Ditemukan</div>
            <h1 class="text-[1.75rem] font-bold text-n-900 leading-tight">Tautan yang Anda Buka Tidak Tersedia</h1>
            <p class="text-base text-n-700 leading-relaxed">
                Halaman atau data jurnal yang Anda cari mungkin telah dipindahkan, belum dibuat, atau alamatnya keliru.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
            <x-button variant="primary" :href="auth()->check() ? route('dashboard') : route('login')" icon="home" class="w-full sm:w-auto">
                Kembali ke Beranda
            </x-button>
        </div>
    </main>
</body>
</html>
