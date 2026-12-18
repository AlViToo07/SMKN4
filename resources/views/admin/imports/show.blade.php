@extends('layouts.app')

@section('title', 'Pratinjau Import #' . $batch->id)

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Pratinjau Batch Import #{{ $batch->id }} — {{ $typeInfo['label'] ?? $batch->type }}"
    subtitle="Berkas: {{ $batch->file_name }}"
    :backHref="route('admin.imports.index')"
    backLabel="Kembali ke Daftar Import Excel">
    <x-slot:badge>
        <x-status-badge :status="$batch->status" />
    </x-slot:badge>

    <x-slot:actions>
        @if ($batch->status === 'preview')
            <x-button type="button" variant="danger-outline"
                onclick="openConfirmModal({
                    formId: 'cancel-import-form',
                    title: 'Batalkan Batch Import',
                    summary: 'Batch #{{ $batch->id }} ({{ $batch->file_name }})',
                    message: 'Data staging sementara akan dibatalkan dan tidak ada perubahan yang ditulis ke master data.',
                    submitLabel: 'Ya, Batalkan Import',
                    variant: 'danger',
                    showNote: false
                })">
                Batalkan
            </x-button>

            @if ($batch->valid_rows > 0)
                <x-button type="button" variant="success" icon="check-circle"
                    onclick="openConfirmModal({
                        formId: 'confirm-import-form',
                        title: 'Konfirmasi &amp; Simpan {{ $batch->valid_rows }} Baris Valid',
                        summary: '{{ $typeInfo['label'] ?? $batch->type }} · {{ $batch->valid_rows }} baris valid{{ $batch->error_rows > 0 ? ' (' . $batch->error_rows . ' baris galat dilewati)' : '' }}',
                        message: 'Baris yang valid akan disimpan secara upsert. Data lama yang tidak ada di berkas tidak akan dihapus.',
                        submitLabel: 'Ya, Konfirmasi &amp; Simpan',
                        variant: 'ok',
                        showNote: false
                    })">
                    Konfirmasi &amp; Tulis {{ $batch->valid_rows }} Baris Valid
                </x-button>
            @endif
        @endif
    </x-slot:actions>
</x-page-header>

@if ($batch->status === 'preview')
    <form id="cancel-import-form" method="POST" action="{{ route('admin.imports.cancel', $batch) }}" class="hidden">@csrf</form>
    @if ($batch->valid_rows > 0)
        <form id="confirm-import-form" method="POST" action="{{ route('admin.imports.confirm', $batch) }}" class="hidden">@csrf</form>
    @endif
@endif

{{-- Stepper Wizard Tahap 3 / 4 --}}
<ol aria-label="Tahapan batch import" class="mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <li class="rounded-[12px] border border-ok-700/25 bg-ok-50 p-3.5 flex items-center gap-2.5 text-sm font-semibold text-ok-800">
        <x-icon name="check-circle" class="size-4.5 shrink-0" />
        <span>1. Unggah Selesai</span>
    </li>
    <li class="rounded-[12px] border border-ok-700/25 bg-ok-50 p-3.5 flex items-center gap-2.5 text-sm font-semibold text-ok-800">
        <x-icon name="check-circle" class="size-4.5 shrink-0" />
        <span>2. Validasi Staging</span>
    </li>
    <li class="rounded-[var(--radius-card)] border {{ $batch->status === 'preview' ? 'border-brand-600 bg-brand-50 text-brand-900' : 'border-ok-700/25 bg-ok-50 text-ok-800' }} p-3.5 flex items-center gap-2.5 text-sm font-semibold">
        <span class="inline-flex size-6 items-center justify-center rounded-full {{ $batch->status === 'preview' ? 'bg-brand-700 text-white' : 'bg-ok-700 text-white' }} text-sm">3</span>
        <span>3. Pratinjau Baris</span>
    </li>
    <li class="rounded-[var(--radius-card)] border {{ $batch->status === 'confirmed' ? 'border-ok-700 bg-ok-50 text-ok-900' : 'border-n-200 bg-surface text-n-700' }} p-3.5 flex items-center gap-2.5 text-sm font-semibold">
        <span class="inline-flex size-6 items-center justify-center rounded-full {{ $batch->status === 'confirmed' ? 'bg-ok-700 text-white' : 'bg-n-200 text-n-800' }} text-sm">4</span>
        <span>{{ $batch->status === 'confirmed' ? '4. Selesai Tersimpan' : ($batch->status === 'cancelled' ? '4. Dibatalkan' : '4. Menunggu Konfirmasi') }}</span>
    </li>
</ol>

<x-alert variant="info" icon="shield-check" title="Konfirmasi Tidak Menghapus Data Lama" class="mb-5">
    Hanya baris berstatus <strong>Valid</strong> yang diproses saat konfirmasi (mode <em>upsert</em>). Baris berstatus <strong>Galat</strong> dilewati tanpa mengubah data yang sudah tersimpan di sistem.
</x-alert>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <x-stat-card label="Total Baris Diperiksa" value="{{ $batch->total_rows }}" icon="sheet" tone="brand" />
    <x-stat-card label="Baris Valid Siap Simpan" value="{{ $batch->valid_rows }}" icon="check-circle" tone="ok" />
    <x-stat-card label="Baris Galat (Dilewati)" value="{{ $batch->error_rows }}" icon="x-circle" tone="{{ $batch->error_rows > 0 ? 'danger' : 'neutral' }}" />
</div>

{{-- Filter Baris Client-Side --}}
<div class="mb-4 flex flex-wrap items-center gap-2">
    <span class="text-sm font-semibold text-n-700 mr-1">Tampilkan baris halaman ini:</span>
    <button type="button" data-import-filter="all" class="min-h-11 rounded-full px-3.5 py-1.5 text-sm font-semibold bg-brand-700 text-white cursor-pointer transition-colors">
        Semua ({{ $rows->count() }})
    </button>
    <button type="button" data-import-filter="error" class="min-h-11 rounded-full px-3.5 py-1.5 text-sm font-semibold bg-n-100 text-n-800 hover:bg-n-200 cursor-pointer transition-colors">
        Hanya Galat
    </button>
    <button type="button" data-import-filter="valid" class="min-h-11 rounded-full px-3.5 py-1.5 text-sm font-semibold bg-n-100 text-n-800 hover:bg-n-200 cursor-pointer transition-colors">
        Hanya Valid
    </button>
</div>

<x-table caption="Pratinjau baris staging import">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-4 py-3.5">Baris</th>
            <th scope="col" class="px-4 py-3.5">Status</th>
            <th scope="col" class="px-4 py-3.5">Data Baris (Staging)</th>
            <th scope="col" class="px-4 py-3.5">Keterangan Validasi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200 text-sm">
        @foreach ($rows as $row)
            <tr data-import-row data-row-status="{{ $row->status }}" class="{{ $row->status === 'error' ? 'bg-danger-50/45' : 'hover:bg-brand-50/40 transition-colors duration-150' }}">
                <td class="px-4 py-3.5 font-mono font-semibold text-n-800 num-tabular">{{ $row->row_no }}</td>
                <td class="px-4 py-3.5">
                    <x-status-badge :status="$row->status" />
                </td>
                <td class="px-4 py-3.5">
                    @if (is_array($row->payload))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($row->payload as $k => $v)
                                <span class="inline-flex items-center gap-1 rounded bg-n-100 border border-n-200 px-2.5 py-0.5 font-mono text-sm text-n-900">
                                    <span class="text-n-600">{{ $k }}:</span>
                                    <span>{{ is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE) }}</span>
                                </span>
                            @endforeach
                        </div>
                    @else
                        <code class="font-mono text-n-800">{{ json_encode($row->payload, JSON_UNESCAPED_UNICODE) }}</code>
                    @endif
                </td>
                <td class="px-4 py-3.5">
                    @if ($row->error_message)
                        <span class="font-semibold text-danger-800">{{ $row->error_message }}</span>
                    @else
                        <span class="text-ok-800 font-semibold">Siap disimpan</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</x-table>

<x-pagination :paginator="$rows" />

<script>
    (function () {
        const buttons = document.querySelectorAll('[data-import-filter]');
        const rows = document.querySelectorAll('[data-import-row]');
        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const filter = btn.getAttribute('data-import-filter');
                buttons.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('bg-brand-700', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('bg-n-100', !active);
                    b.classList.toggle('text-n-800', !active);
                });
                rows.forEach((r) => {
                    const show = filter === 'all' || r.getAttribute('data-row-status') === filter;
                    r.classList.toggle('hidden', !show);
                });
            });
        });
    })();
</script>
@endsection
