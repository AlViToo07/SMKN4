@extends('layouts.app')

@section('title', 'Master Kegiatan Kokurikuler')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Master Data Kegiatan Kokurikuler"
    breadcrumb="Kegiatan Kokurikuler"
    subtitle="Daftar acuan jenis/nama kegiatan di luar kelas yang dapat dipilih langsung oleh guru wali kelas maupun pendamping saat mengisi formulir kokurikuler." />

<x-card title="Tambah Master Kegiatan Kokurikuler" class="mb-6">
    <form method="POST" action="{{ route('admin.cocurricular-activities.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
        @csrf
        <div class="sm:col-span-2 lg:col-span-5">
            <x-field label="Nama Kegiatan" for="cca-name" name="name" :required="true">
                <x-input id="cca-name" name="name" value="{{ old('name') }}" required placeholder="Contoh: Outing Class Industri" />
            </x-field>
        </div>

        <div class="lg:col-span-3">
            <x-field label="Jenis Pelaksanaan" for="cca-mode" name="mode" :required="true">
                <x-select id="cca-mode" name="mode" required>
                    @foreach ($modes as $mKey => $mLabel)
                        <option value="{{ $mKey }}" @selected(old('mode', 'luar_sekolah') === $mKey)>{{ $mLabel }}</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="lg:col-span-4">
            <x-field label="Lokasi Bawaan" for="cca-loc" name="default_location" :optional="true">
                <x-input id="cca-loc" name="default_location" value="{{ old('default_location') }}" placeholder="Contoh: Industri Mitra" />
            </x-field>
        </div>

        <div class="sm:col-span-2 lg:col-span-9">
            <x-field label="Deskripsi Singkat" for="cca-desc" name="description" :optional="true">
                <x-input id="cca-desc" name="description" value="{{ old('description') }}" placeholder="Keterangan tujuan atau panduan singkat kegiatan..." />
            </x-field>
        </div>

        <div class="sm:col-span-2 lg:col-span-3 flex justify-end">
            <x-button type="submit" variant="primary" icon="plus" class="w-full">Tambah Kegiatan</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar master kegiatan kokurikuler">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-5 py-3.5">Nama &amp; Deskripsi Kegiatan</th>
            <th scope="col" class="px-5 py-3.5">Jenis &amp; Lokasi Bawaan</th>
            <th scope="col" class="px-5 py-3.5">Status</th>
            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @forelse ($activities as $act)
            <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                <td class="px-5 py-4">
                    <form id="upd-cca-{{ $act->id }}" method="POST" action="{{ route('admin.cocurricular-activities.update', $act) }}" class="space-y-2">
                        @csrf @method('PUT')
                        <input type="text" name="name" value="{{ $act->name }}" required aria-label="Nama kegiatan {{ $act->name }}"
                            class="w-full min-h-10 rounded-lg border-[1.5px] border-n-300 bg-surface px-3 py-1.5 font-semibold text-n-900">
                        <input type="text" name="description" value="{{ $act->description }}" placeholder="Deskripsi..." aria-label="Deskripsi {{ $act->name }}"
                            class="w-full min-h-10 rounded-lg border border-n-300 bg-surface px-3 py-1 text-sm text-n-700">
                </td>
                <td class="px-5 py-4 space-y-2">
                        <select name="mode" aria-label="Jenis {{ $act->name }}"
                            class="w-full min-h-10 rounded-lg border-[1.5px] border-n-300 bg-surface px-3 py-1.5 text-sm text-n-900">
                            @foreach ($modes as $mKey => $mLabel)
                                <option value="{{ $mKey }}" @selected($act->mode === $mKey)>{{ $mLabel }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="default_location" value="{{ $act->default_location }}" placeholder="Lokasi bawaan..." aria-label="Lokasi {{ $act->name }}"
                            class="w-full min-h-10 rounded-lg border border-n-300 bg-surface px-3 py-1 text-sm text-n-700">
                </td>
                <td class="px-5 py-4">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-n-800 cursor-pointer">
                        <input type="hidden" name="active" value="0">
                        <input type="checkbox" name="active" value="1" @checked($act->active) class="size-4.5 rounded border-n-400 text-brand-700">
                        <span>{{ $act->active ? 'Aktif' : 'Nonaktif' }}</span>
                    </label>
                </td>
                <td class="px-5 py-4 text-right whitespace-nowrap">
                    <div class="inline-flex items-center gap-2">
                        <x-button type="submit" size="sm" variant="secondary">Simpan</x-button>
                    </form>
                        <button type="button"
                            onclick="openConfirmModal({
                                formId: 'del-cca-{{ $act->id }}',
                                title: 'Nonaktifkan Master Kegiatan',
                                summary: '{{ $act->name }}',
                                message: 'Master kegiatan akan dinonaktifkan (soft delete) tanpa menghapus jurnal kokurikuler yang sudah tercatat.',
                                submitLabel: 'Ya, Nonaktifkan',
                                variant: 'danger',
                                showNote: false
                            })"
                            class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                            Hapus
                        </button>
                        <form id="del-cca-{{ $act->id }}" method="POST" action="{{ route('admin.cocurricular-activities.destroy', $act) }}" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">
                    <x-empty-state icon="book" title="Belum ada master kegiatan kokurikuler" description="Tambahkan nama kegiatan di atas sebagai referensi pengisian bagi guru wali kelas maupun pendamping." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>

<x-pagination :paginator="$activities" />
@endsection
