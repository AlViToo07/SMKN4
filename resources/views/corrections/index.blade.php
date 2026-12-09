@extends('layouts.app')

@section('title', 'Permintaan Koreksi Jurnal')

@section('content')
<x-page-header
    title="Permintaan Koreksi Jurnal Pembelajaran"
    subtitle="{{ $canDecide ? 'Tinjau pengajuan perbaikan dari guru dan putuskan apakah jurnal dibuka kembali untuk revisi.' : 'Pantau status permintaan pembukaan kembali jurnal yang telah disahkan atau divalidasi.' }}">
    <x-slot:badge>
        @if (! $canDecide && auth()->user()->hasRole('kepsek'))
            <x-status-badge tone="neutral" icon="eye">Mode Hanya-Baca (Keputusan Waka Kurikulum)</x-status-badge>
        @endif
    </x-slot:badge>
</x-page-header>

@if ($requests->isEmpty())
    <x-card>
        <x-empty-state icon="inbox" title="Belum ada permintaan koreksi jurnal" description="Permintaan koreksi hanya dibuat jika guru menemukan kekeliruan pada jurnal yang sudah disahkan atau divalidasi." />
    </x-card>
@else
    {{-- Mobile Cards (Guru / Mobile Review) --}}
    <div class="space-y-3 md:hidden">
        @foreach ($requests as $req)
            @php($doc = $req->document)
            <x-card>
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            @if ($doc)
                                <div class="text-sm font-bold text-n-900">{{ $doc->classGroup?->name }} — {{ $doc->subject?->name }}</div>
                                <div class="text-xs text-n-500 num-tabular">
                                    {{ $doc->date?->format('d M Y') }} · Jam {{ $doc->period_start }}–{{ $doc->period_end }}
                                </div>
                            @else
                                <div class="text-xs font-mono text-n-500">Jurnal #{{ $req->document_id }}</div>
                            @endif
                            <div class="mt-1 text-xs text-n-600">Pengaju: <strong>{{ $req->requester?->name }}</strong></div>
                        </div>
                        <x-status-badge :status="$req->status" />
                    </div>

                    <div class="rounded-[10px] bg-n-50 border border-n-200 p-3 text-xs text-n-800">
                        <span class="font-semibold text-n-600 block mb-0.5">Alasan Koreksi:</span>
                        {{ $req->reason }}
                    </div>

                    <div class="text-xs text-n-500">
                        Keputusan:
                        {{ $req->decider ? $req->decider->name . ' (' . $req->decided_at?->format('d M Y H:i') . ')' : 'Menunggu Waka Kurikulum' }}
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if ($doc)
                            <x-button size="sm" :variant="$req->status === 'approved' ? 'warn' : 'secondary'" :href="route('journals.show', $doc)" class="flex-1">
                                {{ $req->status === 'approved' ? 'Buka & Revisi Jurnal' : 'Buka Jurnal' }}
                            </x-button>
                        @endif

                        @if ($canDecide && $req->status === 'pending')
                            <x-button size="sm" variant="danger-outline"
                                onclick="openConfirmModal({
                                    formId: 'corr-reject-{{ $req->id }}',
                                    title: 'Tolak Permintaan Koreksi',
                                    summary: '{{ $doc ? $doc->classGroup?->name . ' — ' . $doc->subject?->name : 'Jurnal #' . $req->document_id }} ({{ $req->requester?->name }})',
                                    message: 'Permintaan koreksi akan ditolak dan jurnal tetap terkunci pada status saat ini.',
                                    submitLabel: 'Ya, Tolak',
                                    variant: 'danger',
                                    showNote: false
                                })">
                                Tolak
                            </x-button>
                            <x-button size="sm" variant="success"
                                onclick="openConfirmModal({
                                    formId: 'corr-approve-{{ $req->id }}',
                                    title: 'Setujui & Buka Kunci Jurnal',
                                    summary: '{{ $doc ? $doc->classGroup?->name . ' — ' . $doc->subject?->name : 'Jurnal #' . $req->document_id }} ({{ $req->requester?->name }})',
                                    message: 'Status jurnal akan dikembalikan menjadi Dikembalikan agar guru dapat memperbaiki isi lalu mengesahkan ulang.',
                                    submitLabel: 'Ya, Setujui & Buka Kunci',
                                    variant: 'ok',
                                    showNote: false
                                })">
                                Setujui
                            </x-button>
                        @endif
                    </div>
                </div>
            </x-card>
        @endforeach
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block">
        <x-table caption="Daftar permintaan koreksi jurnal pembelajaran">
            <thead class="bg-n-50 text-xs font-semibold uppercase tracking-wide text-n-600">
                <tr>
                    <th scope="col" class="px-5 py-3">Jurnal Pembelajaran</th>
                    <th scope="col" class="px-5 py-3">Guru Pengaju</th>
                    <th scope="col" class="px-5 py-3">Alasan Koreksi</th>
                    <th scope="col" class="px-5 py-3">Status</th>
                    <th scope="col" class="px-5 py-3">Diputuskan Oleh (Kurikulum)</th>
                    <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-n-200">
                @foreach ($requests as $req)
                    @php($doc = $req->document)
                    <tr class="hover:bg-n-50/70 transition-colors">
                        <td class="px-5 py-3.5">
                            @if ($doc)
                                <div class="font-semibold text-n-900">{{ $doc->classGroup?->name }} — {{ $doc->subject?->name }}</div>
                                <div class="text-xs text-n-500 num-tabular">
                                    {{ $doc->date?->format('d M Y') }} (Jam {{ $doc->period_start }}–{{ $doc->period_end }})
                                    @if ($doc->topic)
                                        &bull; {{ $doc->topic }}
                                    @endif
                                </div>
                            @else
                                <span class="font-mono text-xs text-n-500">Jurnal #{{ $req->document_id }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-medium text-n-800">{{ $req->requester?->name }}</td>
                        <td class="px-5 py-3.5 text-n-700 max-w-xs">{{ $req->reason }}</td>
                        <td class="px-5 py-3.5">
                            <x-status-badge :status="$req->status" />
                        </td>
                        <td class="px-5 py-3.5 text-xs text-n-600">
                            {{ $req->decider ? $req->decider->name . ' (' . $req->decided_at?->format('d M Y H:i') . ')' : 'Menunggu Waka Kurikulum' }}
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                @if ($doc)
                                    <x-button size="sm" :variant="$req->status === 'approved' ? 'warn' : 'secondary'" :href="route('journals.show', $doc)">
                                        {{ $req->status === 'approved' ? 'Buka & Revisi' : 'Buka Jurnal' }}
                                    </x-button>
                                @endif
                                @if ($canDecide && $req->status === 'pending')
                                    <x-button size="sm" variant="success"
                                        onclick="openConfirmModal({
                                            formId: 'corr-approve-{{ $req->id }}',
                                            title: 'Setujui & Buka Kunci Jurnal',
                                            summary: '{{ $doc ? $doc->classGroup?->name . ' — ' . $doc->subject?->name : 'Jurnal #' . $req->document_id }} ({{ $req->requester?->name }})',
                                            message: 'Status jurnal akan dikembalikan menjadi Dikembalikan agar guru dapat memperbaiki isi lalu mengesahkan ulang.',
                                            submitLabel: 'Ya, Setujui & Buka Kunci',
                                            variant: 'ok',
                                            showNote: false
                                        })">
                                        Setujui
                                    </x-button>
                                    <x-button size="sm" variant="danger-outline"
                                        onclick="openConfirmModal({
                                            formId: 'corr-reject-{{ $req->id }}',
                                            title: 'Tolak Permintaan Koreksi',
                                            summary: '{{ $doc ? $doc->classGroup?->name . ' — ' . $doc->subject?->name : 'Jurnal #' . $req->document_id }} ({{ $req->requester?->name }})',
                                            message: 'Permintaan koreksi akan ditolak dan jurnal tetap terkunci pada status saat ini.',
                                            submitLabel: 'Ya, Tolak',
                                            variant: 'danger',
                                            showNote: false
                                        })">
                                        Tolak
                                    </x-button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    </div>

    {{-- Hidden Decision Forms (Waka Kurikulum Only) --}}
    @if ($canDecide)
        @foreach ($requests as $req)
            @if ($req->status === 'pending')
                <form id="corr-approve-{{ $req->id }}" method="POST" action="{{ route('corrections.decide', $req) }}" class="hidden">
                    @csrf
                    <input type="hidden" name="decision" value="approved">
                </form>
                <form id="corr-reject-{{ $req->id }}" method="POST" action="{{ route('corrections.decide', $req) }}" class="hidden">
                    @csrf
                    <input type="hidden" name="decision" value="rejected">
                </form>
            @endif
        @endforeach
    @endif

    <x-pagination :paginator="$requests" />
@endif
@endsection
