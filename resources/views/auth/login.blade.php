@extends('layouts.app')

@section('title', 'Masuk SIMPJ')

@section('content')
<div class="max-w-md mx-auto mt-10 bg-white border border-slate-200 rounded-xl shadow-sm p-6 sm:p-8">
    <h1 class="text-xl font-bold text-slate-900">Masuk ke SIMPJ v2</h1>
    <p class="mt-1 text-sm text-slate-500">Jurnal Pembelajaran, Absensi Harian, dan Monitoring SMKN 4</p>

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
            <input id="password" name="password" type="password" required
                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
        </div>
        <div class="flex items-center justify-between text-sm">
            <label class="inline-flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300">
                Ingat saya
            </label>
        </div>
        <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
            Masuk
        </button>
    </form>

    @if (app()->environment('local'))
        <div class="mt-6 pt-5 border-t border-slate-200 text-xs text-slate-500 space-y-1">
            <div class="font-semibold text-slate-700">Akun Demo Lokal (password: <code>password</code>):</div>
            <div>Admin: <code>admin@smkn4.sch.id</code></div>
            <div>Waka/Kepsek: <code>waka@smkn4.sch.id</code></div>
            <div>Guru + Wali Kelas: <code>budi@smkn4.sch.id</code></div>
            <div>Guru Mapel: <code>siti@smkn4.sch.id</code></div>
        </div>
    @endif
</div>
@endsection
