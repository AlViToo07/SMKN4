@extends('layouts.app')

@section('title', 'Background Login')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Kelola Foto Background Halaman Login"
    breadcrumb="Background Login"
    subtitle="Unggah satu atau beberapa foto suasana sekolah/kegiatan SMKN 4. Seluruh foto berstatus Aktif tampil otomatis bergantian setiap 3 detik (carousel) di halaman masuk." />

<x-card title="Unggah Foto Background Baru" class="mb-6">
    <form method="POST" action="{{ route('admin.login-backgrounds.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
            <div class="md:col-span-6">
                <x-field label="Pilih Foto (Bisa Lebih dari Satu)" for="bg-photos" name="photos" :required="true" hint="Format JPG, JPEG, PNG, atau WEBP. Maksimal 4 MB per foto; disarankan rasio lanskap 16:9.">
                    <input id="bg-photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required
                        class="w-full rounded-[var(--radius-control)] border-[1.5px] border-dashed border-n-400 bg-n-50 p-2.5 text-sm text-n-800 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-800 cursor-pointer">
                </x-field>
                @error('photos.*')
                    <p class="mt-1 text-sm font-semibold text-danger-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-6">
                <x-field label="Judul / Keterangan Singkat" for="bg-title" name="title" :optional="true" hint="Opsional. Jika mengunggah beberapa foto sekaligus, nomor urut otomatis ditambahkan.">
                    <x-input id="bg-title" name="title" value="{{ old('title') }}" placeholder="Contoh: Gedung Utama SMKN 4 Malang" />
                </x-field>
            </div>
        </div>

        <div class="pt-3 border-t border-n-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2.5 min-h-11 text-sm font-semibold text-n-800 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="size-5 rounded border-n-400 text-brand-700">
                <span>Langsung aktifkan pada carousel halaman login (interval 3 detik)</span>
            </label>
            <x-button type="submit" variant="primary" icon="upload">Unggah Foto</x-button>
        </div>
    </form>
</x-card>

<x-card title="Daftar Foto Carousel Login ({{ $backgrounds->count() }})"
    subtitle="{{ $backgrounds->where('is_active', true)->count() }} foto berstatus Aktif saat ini berputar otomatis setiap 3 detik."
    :padding="false">
    @if ($backgrounds->isEmpty())
        <x-empty-state
            icon="image"
            title="Belum ada foto background login"
            description="Unggah satu atau beberapa foto sekolah melalui formulir di atas. Sebelum foto diunggah, halaman login memakai latar belakang standar tema." />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-5">
            @foreach ($backgrounds as $bg)
                <article class="rounded-[var(--radius-card)] border border-n-200 bg-n-50/70 overflow-hidden flex flex-col justify-between">
                    <div class="relative aspect-video bg-n-200 overflow-hidden">
                        <img src="{{ $bg->imageUrl() }}" alt="{{ $bg->title ?: 'Foto background login #' . $bg->id }}"
                            class="h-full w-full object-cover">
                        <div class="absolute top-3 left-3 flex items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-slate-950/80 text-white px-2.5 py-1 text-xs font-bold num-tabular">
                                Urutan #{{ $bg->sort_order }}
                            </span>
                            <x-status-badge :tone="$bg->is_active ? 'ok' : 'neutral'" :icon="$bg->is_active ? 'check-circle' : 'x-circle'">
                                {{ $bg->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-status-badge>
                        </div>
                    </div>

                    <div class="p-4 space-y-3 bg-surface border-t border-n-200">
                        <form method="POST" action="{{ route('admin.login-backgrounds.update', $bg) }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                <div class="sm:col-span-8">
                                    <label for="bg-title-{{ $bg->id }}" class="block text-sm font-semibold text-n-800 mb-1">Judul / Keterangan</label>
                                    <input id="bg-title-{{ $bg->id }}" type="text" name="title" value="{{ $bg->title }}" placeholder="Keterangan foto..."
                                        class="min-h-11 w-full rounded-[var(--radius-control)] border-[1.5px] border-n-300 bg-surface px-3 py-2 text-sm text-n-900">
                                </div>
                                <div class="sm:col-span-4">
                                    <label for="bg-order-{{ $bg->id }}" class="block text-sm font-semibold text-n-800 mb-1">Urutan</label>
                                    <input id="bg-order-{{ $bg->id }}" type="number" name="sort_order" min="0" max="999" value="{{ $bg->sort_order }}" required
                                        class="min-h-11 w-full rounded-[var(--radius-control)] border-[1.5px] border-n-300 bg-surface px-3 py-2 text-sm text-n-900 num-tabular">
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <label class="inline-flex items-center gap-2 min-h-10 text-sm font-semibold text-n-800 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" @checked($bg->is_active) class="size-4.5 rounded border-n-400 text-brand-700">
                                    <span>Tampilkan di Login</span>
                                </label>

                                <div class="flex items-center gap-2">
                                    <x-button type="submit" size="sm" variant="secondary">Simpan</x-button>
                                    <button type="button"
                                        onclick="openConfirmModal({
                                            formId: 'del-bg-{{ $bg->id }}',
                                            title: 'Hapus Foto Background Login',
                                            summary: '{{ addslashes($bg->title ?: 'Foto #' . $bg->id) }}',
                                            message: 'Foto akan dihapus permanen dari daftar dan tidak tampil lagi di halaman login.',
                                            submitLabel: 'Ya, Hapus Foto',
                                            variant: 'danger',
                                            showNote: false
                                        })"
                                        class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </form>

                        <form id="del-bg-{{ $bg->id }}" method="POST" action="{{ route('admin.login-backgrounds.destroy', $bg) }}" class="hidden">
                            @csrf
                            @method('DELETE')
                        </form>

                        <div class="text-xs text-n-600 pt-1 border-t border-n-200">
                            Diunggah oleh {{ $bg->uploader?->name ?? 'Administrator' }} · {{ $bg->created_at?->translatedFormat('d M Y H:i') }} WIB
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-card>
@endsection
