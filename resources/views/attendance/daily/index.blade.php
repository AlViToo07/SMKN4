@extends('layouts.app')

@section('title', 'Absensi Harian')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Absensi Harian Siswa (Jam ke-1)</h1>
        <p class="text-sm text-slate-500">Satu dokumen absensi per rombel per hari efektif, diisi oleh guru penanggung jawab jam ke-1.</p>
    </div>

    <form method="GET" action="{{ route('attendance.daily.index') }}" class="flex items-center gap-2">
        <input type="date" name="date" value="{{ $date->toDateString() }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium cursor-pointer">Pilih Tanggal</button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Rombel</th>
                    <th class="px-4 py-3 text-left">Program</th>
                    <th class="px-4 py-3 text-left">Wali Kelas</th>
                    <th class="px-4 py-3 text-left">Penanggung Jawab Jam ke-1</th>
                    <th class="px-4 py-3 text-left">Status Dokumen</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    @php
                        $cg = $row['class_group'];
                        $att = $row['attendance'];
                        $res = $row['resolution'];
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $cg->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $cg->program->code }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $cg->homeroomTeacher?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if (! $res['is_effective_day'])
                                <span class="text-xs text-amber-700 font-medium">Hari Tidak Efektif</span>
                            @else
                                <div>{{ ($att?->responsibleTeacher ?? $res['teacher'])?->name ?? 'Belum ditentukan' }}</div>
                                <div class="text-xs text-slate-400">Sumber: {{ $res['source'] }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($att)
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold
                                    {{ $att->status === 'final' ? 'bg-emerald-100 text-emerald-800' : ($att->status === 'signed' ? 'bg-indigo-100 text-indigo-800' : ($att->status === 'reopened' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700')) }}">
                                    {{ strtoupper($att->status) }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400">Belum Dibuka</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($res['is_effective_day'])
                                <a href="{{ route('attendance.daily.show', ['classGroup' => $cg->id, 'date' => $date->toDateString()]) }}"
                                    class="inline-flex px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100">
                                    {{ $att ? 'Buka Absensi' : 'Isi Absensi' }}
                                </a>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data rombel aktif pada tahun ajaran berjalan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
