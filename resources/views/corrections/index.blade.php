@extends('layouts.app')

@section('title', 'Permintaan Koreksi')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Permintaan Koreksi Dokumen Terkunci</h1>
    <p class="text-sm text-slate-500">Pembukaan kunci dokumen final/validated dilakukan oleh Waka/Kepsek.</p>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Dokumen</th>
                    <th class="px-4 py-3 text-left">Pengaju</th>
                    <th class="px-4 py-3 text-left">Alasan</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Keputusan</th>
                    @if ($canDecide)
                        <th class="px-4 py-3 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($requests as $req)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $req->document_type }} #{{ $req->document_id }}</td>
                        <td class="px-4 py-3">{{ $req->requester?->name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $req->reason }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold
                                {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ strtoupper($req->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">
                            {{ $req->decider ? $req->decider->name . ' (' . $req->decided_at?->format('d M Y H:i') . ')' : '—' }}
                        </td>
                        @if ($canDecide)
                            <td class="px-4 py-3 text-right">
                                @if ($req->status === 'pending')
                                    <div class="inline-flex gap-2">
                                        <form method="POST" action="{{ route('corrections.decide', $req) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button type="submit" class="px-3 py-1 rounded bg-emerald-600 text-white text-xs font-semibold cursor-pointer">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('corrections.decide', $req) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button type="submit" class="px-3 py-1 rounded bg-rose-600 text-white text-xs font-semibold cursor-pointer">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Selesai</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada permintaan koreksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $requests->links() }}</div>
@endsection
