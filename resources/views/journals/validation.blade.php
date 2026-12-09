@extends('layouts.app')

@section('title', 'Validasi Jurnal Waka')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Monitoring &amp; Validasi Jurnal (Waka/Kepsek)</h1>
        <p class="text-sm text-slate-500">Periksa jurnal yang telah disahkan guru lalu validasi atau kembalikan dengan catatan.</p>
    </div>

    <div class="flex items-center gap-2 text-xs font-semibold">
        @foreach (['signed' => 'Menunggu Validasi', 'validated' => 'Tervalidasi', 'returned' => 'Dikembalikan', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('journals.validation', ['status' => $key]) }}"
                class="px-3 py-2 rounded-lg border {{ $statusFilter === $key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>

<div class="space-y-4">
    @forelse ($journals as $j)
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div class="space-y-1 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $j->classGroup->name }} — {{ $j->subject->name }}</span>
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700">{{ $j->date->format('d M Y') }} (Jam {{ $j->period_start }}–{{ $j->period_end }})</span>
                        <span class="px-2 py-0.5 rounded text-xs font-semibold
                            {{ $j->status === 'validated' ? 'bg-emerald-100 text-emerald-800' : ($j->status === 'signed' ? 'bg-indigo-100 text-indigo-800' : 'bg-rose-100 text-rose-800') }}">
                            {{ strtoupper($j->status) }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-800">
                            {{ \App\Models\TeacherJournal::SESSION_STATUSES[$j->session_status] ?? $j->session_status }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500">
                        Pelaksana: {{ $j->teacher?->name ?? '—' }} &bull; Ruang: {{ $j->room ?: '—' }}
                        @if ($j->absence_reason)
                            &bull; Alasan: <span class="font-semibold text-rose-700">{{ $j->absence_reason }}</span>
                        @endif
                    </div>
                    @if ($j->topic || $j->activity)
                        <div class="mt-2 text-sm text-slate-700">
                            <div><span class="font-semibold">Materi:</span> {{ $j->topic }}</div>
                            <div class="text-xs text-slate-600 mt-1">{{ $j->activity }}</div>
                        </div>
                    @endif
                    @if ($j->validation_note)
                        <div class="mt-2 text-xs text-slate-600 bg-slate-50 px-3 py-1.5 rounded border border-slate-200">
                            Catatan Validasi: {{ $j->validation_note }}
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2 shrink-0">
                    <a href="{{ route('journals.show', $j) }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                        Pantau Detail
                    </a>
                    @if ($j->status === 'signed')
                        <button type="button"
                            onclick="openConfirmModal({
                                formId: 'validate-form-{{ $j->id }}',
                                title: 'Validasi Jurnal',
                                message: 'Validasi jurnal {{ $j->classGroup->name }} ({{ $j->subject->name }})? Dokumen akan terkunci.',
                                submitLabel: 'Validasi',
                                showNote: true,
                                requireNote: false,
                                noteFieldName: 'validation_note'
                            })"
                            class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 cursor-pointer">
                            Validasi
                        </button>
                        <button type="button"
                            onclick="openConfirmModal({
                                formId: 'return-form-{{ $j->id }}',
                                title: 'Kembalikan Jurnal ke Guru',
                                message: 'Masukkan catatan revisi untuk dikembalikan ke guru.',
                                submitLabel: 'Kembalikan',
                                showNote: true,
                                requireNote: true,
                                noteFieldName: 'validation_note'
                            })"
                            class="px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700 cursor-pointer">
                            Kembalikan
                        </button>

                        <form id="validate-form-{{ $j->id }}" method="POST" action="{{ route('journals.validate', $j) }}" class="hidden">
                            @csrf
                            <input type="hidden" name="decision" value="validate">
                            <input type="hidden" name="validation_note" value="">
                        </form>
                        <form id="return-form-{{ $j->id }}" method="POST" action="{{ route('journals.validate', $j) }}" class="hidden">
                            @csrf
                            <input type="hidden" name="decision" value="return">
                            <input type="hidden" name="validation_note" value="">
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-sm text-slate-500">
            Tidak ada jurnal pada filter ini.
        </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $journals->links() }}
</div>
@endsection
