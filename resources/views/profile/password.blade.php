@extends('layouts.app')

@section('title', 'Ubah Kata Sandi')

@section('content')
<x-page-header
    title="Ubah Kata Sandi"
    breadcrumb="Ubah Kata Sandi"
    subtitle="Perbarui kata sandi akun Anda secara mandiri. Gunakan kombinasi minimal 8 karakter yang kuat." />

<div class="max-w-xl">
    <x-card title="Keamanan Akun">
        <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-field label="Kata Sandi Saat Ini" for="current-password" name="current_password" :required="true">
                <x-input id="current-password" type="password" name="current_password" autocomplete="current-password" required placeholder="Masukkan kata sandi Anda saat ini" />
            </x-field>

            <x-field label="Kata Sandi Baru" for="new-password" name="password" :required="true" hint="Minimal 8 karakter dan berbeda dari kata sandi saat ini.">
                <x-input id="new-password" type="password" name="password" autocomplete="new-password" required placeholder="Minimal 8 karakter" />
            </x-field>

            <x-field label="Konfirmasi Kata Sandi Baru" for="new-password-confirm" name="password_confirmation" :required="true">
                <x-input id="new-password-confirm" type="password" name="password_confirmation" autocomplete="new-password" required placeholder="Ulangi kata sandi baru" />
            </x-field>

            <div class="pt-3 border-t border-n-200 flex items-center justify-end gap-3">
                <x-button variant="secondary" :href="route('dashboard')">Kembali</x-button>
                <x-button type="submit" variant="primary" icon="key">Simpan Kata Sandi Baru</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
