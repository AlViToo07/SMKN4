@extends('layouts.app')

@section('title', 'Manajemen Akun & Peran')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Manajemen Akun & Peran Pengguna"
    breadcrumb="Akun & Peran"
    subtitle="Peran admin, waka_kurikulum, dan kepsek ditetapkan secara manual. Peran guru disinkronkan otomatis saat akun terhubung ke profil guru aktif.">
    <x-slot:actions>
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2.5">
            <label for="user-search" class="sr-only">Cari nama, email, atau NIP pengguna</label>
            <x-input id="user-search" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama, email, NIP..." class="!w-60" />
            <x-button type="submit" variant="secondary" icon="search">Cari</x-button>
            @if (! empty($search))
                <x-button variant="ghost" size="sm" :href="route('admin.users.index')">Reset</x-button>
            @endif
        </form>
    </x-slot:actions>
</x-page-header>

<x-card title="Buat Akun Pengguna Baru" class="mb-6">
    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-field label="Nama Lengkap" for="u-name" name="name" :required="true">
                <x-input id="u-name" name="name" placeholder="Nama lengkap pengguna" required />
            </x-field>

            <x-field label="Email Login" for="u-email" name="email" :required="true">
                <x-input id="u-email" type="email" name="email" placeholder="nama@smkn4.sch.id" required />
            </x-field>

            <x-field label="Kata Sandi Awal" for="u-pass" name="password" :required="true">
                <x-input id="u-pass" type="password" name="password" placeholder="Minimal 6 karakter" required />
            </x-field>

            <x-field label="Hubungkan Profil Guru" for="u-teacher" name="teacher_id" :optional="true" hint="Hanya dapat dikombinasikan dengan peran Waka Kurikulum/Kepsek, tidak dapat digabung dengan Admin.">
                <x-select id="u-teacher" name="teacher_id">
                    <option value="">-- Tanpa Profil Guru --</option>
                    @foreach ($unlinkedTeachers as $t)
                        <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->employee_no }})</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="pt-3 border-t border-n-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-4 text-sm font-medium text-n-900">
                <span class="font-semibold text-n-700">Peran Manual:</span>
                <label class="inline-flex items-center gap-2 min-h-10 cursor-pointer">
                    <input type="checkbox" name="manual_roles[]" value="admin" class="size-5 rounded border-n-400 text-brand-700">
                    <span>Admin</span>
                </label>
                <label class="inline-flex items-center gap-2 min-h-10 cursor-pointer">
                    <input type="checkbox" name="manual_roles[]" value="waka_kurikulum" class="size-5 rounded border-n-400 text-brand-700">
                    <span>Waka Kurikulum</span>
                </label>
                <label class="inline-flex items-center gap-2 min-h-10 cursor-pointer">
                    <input type="checkbox" name="manual_roles[]" value="kepsek" class="size-5 rounded border-n-400 text-brand-700">
                    <span>Kepala Sekolah</span>
                </label>
            </div>

            <x-button type="submit" variant="primary" icon="plus">Buat Akun</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar akun dan peran pengguna DigiKBM">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-5 py-3.5">Pengguna &amp; Status</th>
            <th scope="col" class="px-5 py-3.5">Profil Guru (Peran Otomatis)</th>
            <th scope="col" class="px-5 py-3.5">Peran Aktif Saat Ini</th>
            <th scope="col" class="px-5 py-3.5">Login Terakhir</th>
            <th scope="col" class="px-5 py-3.5 text-right">Pengaturan Peran Manual &amp; Aktivasi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @foreach ($users as $u)
            <tr class="hover:bg-brand-50/40 transition-colors duration-150 {{ ! $u->is_active ? 'bg-n-100/70' : '' }}">
                <td class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-n-900">{{ $u->name }}</span>
                        @if (! $u->is_active)
                            <x-status-badge status="inactive">Nonaktif</x-status-badge>
                        @endif
                    </div>
                    <div class="text-sm text-n-600">{{ $u->email }}</div>
                </td>
                <td class="px-5 py-4 text-sm">
                    @if ($u->teacher)
                        <div class="font-semibold text-n-900">{{ $u->teacher->name }}</div>
                        <div class="text-n-600 font-mono">{{ $u->teacher->employee_no }}</div>
                    @else
                        <span class="text-n-500">—</span>
                    @endif
                </td>
                <td class="px-5 py-4">
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($u->getRoleNames() as $role)
                            @if ($role === 'guru')
                                <x-status-badge tone="ok" icon="lock">guru (otomatis)</x-status-badge>
                            @else
                                <x-status-badge tone="brand">{{ $role }}</x-status-badge>
                            @endif
                        @empty
                            <x-status-badge tone="neutral">Tanpa Peran</x-status-badge>
                        @endforelse
                    </div>
                </td>
                <td class="px-5 py-4 text-sm text-n-700 num-tabular">
                    {{ $u->last_login_at?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}
                </td>
                <td class="px-5 py-4 text-right">
                    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="inline-flex flex-wrap items-center justify-end gap-3 text-sm">
                        @csrf @method('PUT')
                        <input type="hidden" name="name" value="{{ $u->name }}">
                        <input type="hidden" name="email" value="{{ $u->email }}">

                        <label class="inline-flex items-center gap-1.5 {{ $u->teacher ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                            title="{{ $u->teacher ? 'Akun yang terhubung ke profil guru tidak dapat diberi peran admin.' : '' }}">
                            <input type="checkbox" name="manual_roles[]" value="admin" @checked($u->hasRole('admin')) @disabled($u->teacher !== null) class="size-4.5 rounded border-n-400 text-brand-700 disabled:cursor-not-allowed">
                            <span>admin</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="manual_roles[]" value="waka_kurikulum" @checked($u->hasRole('waka_kurikulum')) class="size-4.5 rounded border-n-400 text-brand-700">
                            <span>waka_kurikulum</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="manual_roles[]" value="kepsek" @checked($u->hasRole('kepsek')) class="size-4.5 rounded border-n-400 text-brand-700">
                            <span>kepsek</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer border-l border-n-300 pl-3 font-semibold text-n-900">
                            <input type="checkbox" name="is_active" value="1" @checked($u->is_active) class="size-4.5 rounded border-n-400 text-ok-700">
                            <span>Aktif</span>
                        </label>
                        <x-button type="submit" size="sm" variant="secondary">Simpan</x-button>
                    </form>
                    <div class="mt-2 flex justify-end">
                        <x-button type="button" size="sm" variant="warn" icon="key"
                            data-open-reset-password
                            data-action="{{ route('admin.users.reset-password', $u) }}"
                            data-user-id="{{ $u->id }}"
                            data-user-name="{{ $u->name }}"
                            data-user-email="{{ $u->email }}"
                            data-user-nip="{{ $u->teacher?->employee_no ?? '' }}">
                            Reset Sandi
                        </x-button>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</x-table>

<x-pagination :paginator="$users" />

{{-- Modal Reset Kata Sandi Pengguna (Khusus Admin untuk Guru/Staf Lupa Password) --}}
@php
    $reopenResetUser = old('reset_user_id') ? $users->getCollection()->firstWhere('id', (int) old('reset_user_id')) : null;
    $reopenReset = $errors->has('new_password') && old('reset_user_id');
@endphp
<x-modal id="reset-password-modal" title="Reset Kata Sandi Pengguna">
    <div class="flex items-start justify-between gap-3">
        <div class="space-y-1">
            <h3 id="reset-password-modal-title" class="text-xl font-bold text-n-900">Reset Kata Sandi Pengguna</h3>
            <p class="text-sm text-n-600">Tetapkan kata sandi baru untuk guru/staf yang lupa kata sandi.</p>
        </div>
        <button type="button" data-reset-modal-close aria-label="Tutup dialog"
            class="min-h-11 min-w-11 -mr-2 -mt-2 inline-flex items-center justify-center rounded-full text-n-600 hover:bg-n-100 hover:text-n-900 cursor-pointer">
            <x-icon name="x" class="size-5" />
        </button>
    </div>

    <div id="reset-user-summary" class="mt-4 rounded-[var(--radius-control)] border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900 space-y-0.5">
        <div class="font-bold text-base" id="reset-user-name">{{ $reopenResetUser?->name ?? '—' }}</div>
        <div id="reset-user-meta" class="font-mono text-xs sm:text-sm">
            {{ $reopenResetUser ? ($reopenResetUser->email . ($reopenResetUser->teacher ? ' · NIP: ' . $reopenResetUser->teacher->employee_no : '')) : '' }}
        </div>
    </div>

    <form id="reset-password-form" method="POST"
        action="{{ old('reset_user_id') ? route('admin.users.reset-password', (int) old('reset_user_id')) : '#' }}"
        class="mt-5 space-y-4">
        @csrf
        <input type="hidden" id="reset_user_id" name="reset_user_id" value="{{ old('reset_user_id') }}">

        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="reset-new-password" class="text-[0.9375rem] font-semibold text-n-800">
                    Kata Sandi Baru <span class="text-danger-600 font-bold" aria-hidden="true">*</span>
                </label>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="btn-generate-password"
                        class="min-h-9 rounded-lg border border-n-300 bg-surface px-2.5 py-1 text-xs font-semibold text-n-800 hover:bg-n-50 cursor-pointer">
                        Buat Acak
                    </button>
                    <button type="button" id="btn-copy-reset-password"
                        class="min-h-9 inline-flex items-center gap-1 rounded-lg border border-n-300 bg-surface px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-50 cursor-pointer">
                        <x-icon name="copy" class="size-3.5" />
                        <span data-copy-reset-label>Salin</span>
                    </button>
                </div>
            </div>
            <div class="relative">
                <x-input id="reset-new-password" type="password" name="new_password" minlength="6" required autocomplete="new-password" placeholder="Minimal 6 karakter" class="pr-14" />
                <button type="button" data-toggle-password="reset-new-password" aria-label="Tampilkan atau sembunyikan kata sandi baru" aria-pressed="false"
                    class="absolute inset-y-0 right-0 min-w-12 inline-flex items-center justify-center text-n-700 hover:text-n-900 cursor-pointer rounded-r-[10px]">
                    <span data-eye-show><x-icon name="eye" class="size-5" /></span>
                    <span data-eye-hide class="hidden"><x-icon name="eye-off" class="size-5" /></span>
                </button>
            </div>
            @error('new_password')
                <p role="alert" class="text-sm font-semibold text-danger-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="reset-new-password-confirm" class="block text-[0.9375rem] font-semibold text-n-800">
                Ulangi Kata Sandi Baru <span class="text-danger-600 font-bold" aria-hidden="true">*</span>
            </label>
            <div class="relative">
                <x-input id="reset-new-password-confirm" type="password" name="new_password_confirmation" minlength="6" required autocomplete="new-password" placeholder="Ketik ulang kata sandi baru" class="pr-14" />
                <button type="button" data-toggle-password="reset-new-password-confirm" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi" aria-pressed="false"
                    class="absolute inset-y-0 right-0 min-w-12 inline-flex items-center justify-center text-n-700 hover:text-n-900 cursor-pointer rounded-r-[10px]">
                    <span data-eye-show><x-icon name="eye" class="size-5" /></span>
                    <span data-eye-hide class="hidden"><x-icon name="eye-off" class="size-5" /></span>
                </button>
            </div>
        </div>

        <p class="text-xs sm:text-sm text-n-600 leading-relaxed">
            Sesi login lama pengguna akan diputus otomatis. Sampaikan kata sandi baru ini secara langsung kepada pemilik akun dan catatannya terekam di Activity Log.
        </p>

        <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
            <x-button type="button" variant="secondary" data-reset-modal-close>Batal</x-button>
            <x-button type="submit" variant="primary" icon="key">Simpan Kata Sandi Baru</x-button>
        </div>
    </form>
</x-modal>

<script>
    (function () {
        const modal = document.getElementById('reset-password-modal');
        const form = document.getElementById('reset-password-form');
        const hiddenId = document.getElementById('reset_user_id');
        const nameEl = document.getElementById('reset-user-name');
        const metaEl = document.getElementById('reset-user-meta');
        const passInput = document.getElementById('reset-new-password');
        const confirmInput = document.getElementById('reset-new-password-confirm');
        const genBtn = document.getElementById('btn-generate-password');
        const copyBtn = document.getElementById('btn-copy-reset-password');
        const copyLabel = copyBtn?.querySelector('[data-copy-reset-label]');
        if (!modal || !form) return;

        let lastTrigger = null;

        const openModal = (trigger) => {
            lastTrigger = trigger || document.activeElement;
            if (trigger) {
                form.setAttribute('action', trigger.getAttribute('data-action') || '#');
                if (hiddenId) hiddenId.value = trigger.getAttribute('data-user-id') || '';
                const uName = trigger.getAttribute('data-user-name') || '—';
                const uEmail = trigger.getAttribute('data-user-email') || '';
                const uNip = trigger.getAttribute('data-user-nip') || '';
                if (nameEl) nameEl.textContent = uName;
                if (metaEl) metaEl.textContent = uNip ? `${uEmail} · NIP: ${uNip}` : uEmail;
                if (passInput) passInput.value = '';
                if (confirmInput) confirmInput.value = '';
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => passInput?.focus(), 20);
        };

        const closeModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        };

        document.querySelectorAll('[data-open-reset-password]').forEach((btn) => {
            btn.addEventListener('click', () => openModal(btn));
        });

        modal.querySelectorAll('[data-reset-modal-close]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                e.preventDefault();
                closeModal();
            }
        });

        genBtn?.addEventListener('click', () => {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            let rnd = 'Smkn4#';
            for (let i = 0; i < 6; i++) {
                rnd += chars[Math.floor(Math.random() * chars.length)];
            }
            if (passInput) {
                passInput.value = rnd;
                passInput.type = 'text';
            }
            if (confirmInput) {
                confirmInput.value = rnd;
                confirmInput.type = 'text';
            }
            modal.querySelectorAll('[data-toggle-password]').forEach((toggle) => {
                toggle.setAttribute('aria-pressed', 'true');
                toggle.querySelector('[data-eye-show]')?.classList.add('hidden');
                toggle.querySelector('[data-eye-hide]')?.classList.remove('hidden');
            });
        });

        copyBtn?.addEventListener('click', async () => {
            const val = passInput?.value || '';
            if (!val) return;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(val);
                }
                if (copyLabel) {
                    copyLabel.textContent = 'Tersalin ✓';
                    setTimeout(() => { copyLabel.textContent = 'Salin'; }, 1800);
                }
            } catch {}
        });

        @if ($reopenReset)
            openModal(null);
        @endif
    })();
</script>
@endsection
