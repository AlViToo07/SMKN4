@extends('layouts.app')

@section('title', 'Permintaan Koreksi Jurnal')

@section('content')
<x-page-header
    title="Permintaan Koreksi Jurnal Pembelajaran"
    breadcrumb="Permintaan Koreksi"
    subtitle="{{ $canDecide ? 'Tinjau pengajuan perbaikan dari guru dan putuskan apakah jurnal dibuka kembali untuk revisi.' : 'Pantau status permintaan pembukaan kembali jurnal yang telah disahkan atau divalidasi.' }}">
    <x-slot:badge>
        @if (! $canDecide && auth()->user()->hasRole('kepsek'))
            <x-status-badge tone="neutral" icon="eye">Mode Hanya-Baca (Keputusan Waka Kurikulum)</x-status-badge>
        @endif
    </x-slot:badge>
    <x-slot:actions>
        <form method="GET" action="{{ route('corrections.index') }}" class="flex flex-wrap items-center gap-2">
            <label for="corr-status" class="sr-only">Filter status</label>
            <x-select id="corr-status" name="status" class="!w-auto">
                <option value="all" @selected(($statusFilter ?? 'all') === 'all')>Semua Status</option>
                <option value="pending" @selected(($statusFilter ?? 'all') === 'pending')>Menunggu</option>
                <option value="approved" @selected(($statusFilter ?? 'all') === 'approved')>Disetujui</option>
                <option value="rejected" @selected(($statusFilter ?? 'all') === 'rejected')>Ditolak</option>
            </x-select>
            <label for="corr-search" class="sr-only">Cari pengaju atau alasan</label>
            <x-input id="corr-search" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama / alasan..." class="!w-44" />
            <x-button type="submit" variant="secondary" size="sm" icon="search">Filter</x-button>
            @if (($statusFilter ?? 'all') !== 'all' || ! empty($search))
                <x-button variant="ghost" size="sm" :href="route('corrections.index')">Reset</x-button>
            @endif
        </form>
    </x-slot:actions>
</x-page-header>

@if ($requests->isEmpty())
    <x-card>
        <x-empty-state icon="inbox" title="Belum ada permintaan koreksi jurnal" description="Permintaan koreksi hanya dibuat jika guru menemukan kekeliruan pada jurnal yang sudah disahkan atau divalidasi." />
    </x-card>
@else
    {{-- Mobile Cards (Guru / Mobile Review) --}}
    <div class="space-y-4 md:hidden">
        @foreach ($requests as $req)
            @php($doc = $req->document)
            <x-card :interactive="true">
                <div class="space-y-3.5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            @if ($doc instanceof \App\Contracts\Signable)
                                <div class="text-base font-bold text-n-900">{{ $doc->documentTitle() }}</div>
                                <div class="text-sm text-n-600 num-tabular">
                                    {{ $doc->documentSubtitle() }}
                                </div>
                            @elseif ($doc)
                                <div class="text-base font-bold text-n-900">{{ $doc->classGroup?->name }} — {{ $doc->subject?->name }}</div>
                                <div class="text-sm text-n-600 num-tabular">
                                    {{ $doc->date?->translatedFormat('d M Y') }} · Jam {{ $doc->period_start }}–{{ $doc->period_end }}
                                </div>
                            @else
                                <div class="text-sm font-mono text-n-600">Dokumen #{{ $req->document_id }}</div>
                            @endif
                            <div class="text-sm text-n-700">Pengaju: <strong>{{ $req->requester?->name }}</strong></div>
                        </div>
                        <x-status-badge :status="$req->status" />
                    </div>

                    <div class="rounded-[10px] bg-n-50 border border-n-200 p-3.5 text-[0.9375rem] text-n-800 leading-relaxed">
                        <span class="font-semibold text-n-700 block mb-1">Alasan Koreksi:</span>
                        {{ $req->reason }}
                    </div>

                    <div class="text-sm text-n-600">
                        Keputusan:
                        {{ $req->decider ? $req->decider->name . ' (' . $req->decided_at?->translatedFormat('d M Y H:i') . ')' : 'Menunggu Waka Kurikulum' }}
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        @if ($doc instanceof \App\Contracts\Signable)
                            <x-button size="sm" :variant="$req->status === 'approved' ? 'warn' : 'secondary'" :href="$doc->detailUrl()" class="flex-1">
                                {{ $req->status === 'approved' ? 'Buka & Revisi Jurnal' : 'Buka Jurnal' }}
                            </x-button>
                        @elseif ($doc)
                            <x-button size="sm" :variant="$req->status === 'approved' ? 'warn' : 'secondary'" :href="route('journals.show', $doc)" class="flex-1">
                                {{ $req->status === 'approved' ? 'Buka & Revisi Jurnal' : 'Buka Jurnal' }}
                            </x-button>
                        @endif

                        @if ($canDecide && $req->status === 'pending')
                            @php($docSummary = $doc instanceof \App\Contracts\Signable ? $doc->documentTitle() : ('Dokumen #' . $req->document_id))
                            <x-button size="sm" variant="danger-outline"
                                onclick="openConfirmModal({
                                    formId: 'corr-reject-{{ $req->id }}',
                                    title: 'Tolak Permintaan Koreksi',
                                    summary: '{{ $docSummary }} ({{ $req->requester?->name }})',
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
                                    summary: '{{ $docSummary }} ({{ $req->requester?->name }})',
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

    {{-- Desktop Table (>= 15px, header lengket) --}}
    <div class="hidden md:block">
        <x-table caption="Daftar permintaan koreksi jurnal pembelajaran">
            <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
                <tr>
                    <th scope="col" class="px-4 py-3.5">Jurnal Pembelajaran</th>
                    <th scope="col" class="px-3.5 py-3.5">Guru Pengaju</th>
                    <th scope="col" class="px-3.5 py-3.5">Alasan Koreksi</th>
                    <th scope="col" class="px-3.5 py-3.5">Status</th>
                    <th scope="col" class="px-3.5 py-3.5">Diputuskan Oleh</th>
                    <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-n-200">
                @foreach ($requests as $req)
                    @php($doc = $req->document)
                    <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                        <td class="px-4 py-3.5">
                            @if ($doc instanceof \App\Contracts\Signable)
                                <div class="font-semibold text-n-900">{{ $doc->documentTitle() }}</div>
                                <div class="text-sm text-n-600 num-tabular">
                                    {{ $doc->documentSubtitle() }}
                                    @if (isset($doc->topic) && $doc->topic)
                                        &bull; {{ $doc->topic }}
                                    @endif
                                </div>
                            @elseif ($doc)
                                <div class="font-semibold text-n-900">{{ $doc->classGroup?->name }} — {{ $doc->subject?->name }}</div>
                                <div class="text-sm text-n-600 num-tabular">
                                    {{ $doc->date?->translatedFormat('d M Y') }} (Jam {{ $doc->period_start }}–{{ $doc->period_end }})
                                    @if ($doc->topic)
                                        &bull; {{ $doc->topic }}
                                    @endif
                                </div>
                            @else
                                <span class="font-mono text-sm text-n-600">Dokumen #{{ $req->document_id }}</span>
                            @endif
                        </td>
                        <td class="px-3.5 py-3.5 font-semibold text-n-900">{{ $req->requester?->name }}</td>
                        <td class="px-3.5 py-3.5 text-n-800 max-w-xs leading-relaxed">{{ $req->reason }}</td>
                        <td class="px-3.5 py-3.5">
                            <x-status-badge :status="$req->status" />
                        </td>
                        <td class="px-3.5 py-3.5 text-sm text-n-700">
                            {{ $req->decider ? $req->decider->name . ' (' . $req->decided_at?->translatedFormat('d M Y H:i') . ')' : 'Menunggu Waka Kurikulum' }}
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                @if ($doc instanceof \App\Contracts\Signable)
                                    <x-button size="sm" :variant="$req->status === 'approved' ? 'warn' : 'secondary'" :href="$doc->detailUrl()">
                                        {{ $req->status === 'approved' ? 'Buka & Revisi' : 'Buka Jurnal' }}
                                    </x-button>
                                @elseif ($doc)
                                    <x-button size="sm" :variant="$req->status === 'approved' ? 'warn' : 'secondary'" :href="route('journals.show', $doc)">
                                        {{ $req->status === 'approved' ? 'Buka & Revisi' : 'Buka Jurnal' }}
                                    </x-button>
                                @endif
                                @if ($canDecide && $req->status === 'pending')
                                    @php($docSummary = $doc instanceof \App\Contracts\Signable ? $doc->documentTitle() : ('Dokumen #' . $req->document_id))
                                    <x-button size="sm" variant="success"
                                        onclick="openConfirmModal({
                                            formId: 'corr-approve-{{ $req->id }}',
                                            title: 'Setujui & Buka Kunci Jurnal',
                                            summary: '{{ $docSummary }} ({{ $req->requester?->name }})',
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
                                            summary: '{{ $docSummary }} ({{ $req->requester?->name }})',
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
