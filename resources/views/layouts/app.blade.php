<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIMPJ') — SMKN 4</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-slate-900 text-lg tracking-tight">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-600 text-white text-sm font-bold">S4</span>
                    <span>SIMPJ <span class="text-xs font-medium text-slate-500">v2</span></span>
                </a>
                @auth
                    <nav class="hidden md:flex items-center gap-1 text-sm font-medium">
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Dashboard</a>
                        <a href="{{ route('attendance.daily.index') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('attendance.daily.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Absensi Harian</a>
                        @hasanyrole('wali_kelas|waka_kepsek|admin')
                            <a href="{{ route('attendance.weekly.index') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('attendance.weekly.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Cek Mingguan</a>
                        @endhasanyrole
                        <a href="{{ route('attendance.recap') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('attendance.recap') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Rekap</a>
                        <a href="{{ route('journals.index') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('journals.index', 'journals.edit') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Jurnal Guru</a>
                        @hasanyrole('waka_kepsek|admin')
                            <a href="{{ route('journals.validation') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('journals.validation') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Validasi Waka</a>
                            <a href="{{ route('logs.index') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('logs.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Log Audit</a>
                        @endhasanyrole
                        <a href="{{ route('corrections.index') }}" class="px-3 py-2 rounded-md {{ request()->routeIs('corrections.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Koreksi</a>
                        @role('admin')
                            <div class="relative group">
                                <button type="button" class="px-3 py-2 rounded-md {{ request()->routeIs('admin.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Master &amp; Import ▾</button>
                                <div class="hidden group-hover:block absolute left-0 top-full w-52 bg-white border border-slate-200 rounded-lg shadow-lg py-1 z-40">
                                    <a href="{{ route('admin.academic.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Tahun Ajaran, Program &amp; Libur</a>
                                    <a href="{{ route('admin.teachers.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Data Guru</a>
                                    <a href="{{ route('admin.class-groups.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Rombongan Belajar</a>
                                    <a href="{{ route('admin.students.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Data Siswa</a>
                                    <a href="{{ route('admin.subjects.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Mata Pelajaran</a>
                                    <a href="{{ route('admin.schedules.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Jadwal Blok</a>
                                    <a href="{{ route('admin.users.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Akun &amp; Peran</a>
                                    <div class="border-t border-slate-100 my-1"></div>
                                    <a href="{{ route('admin.imports.index') }}" class="block px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Import Excel</a>
                                </div>
                            </div>
                        @endrole
                    </nav>
                @endauth
            </div>

            @auth
                <div class="flex items-center gap-3">
                    <div class="text-right hidden sm:block">
                        <div class="text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-slate-500">
                            {{ auth()->user()->getRoleNames()->implode(', ') ?: 'tanpa peran' }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-md border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if (session('success'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                {{ session('warning') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- Reusable Confirmation Pop-up Modal for Legalisir ("Sah") & Decisions --}}
    <div id="confirm-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
            <h3 id="confirm-modal-title" class="text-lg font-semibold text-slate-900">Konfirmasi Pengesahan</h3>
            <p id="confirm-modal-message" class="mt-2 text-sm text-slate-600"></p>
            <div id="confirm-modal-note-wrap" class="mt-4 hidden">
                <label for="confirm-modal-note" class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                <textarea id="confirm-modal-note" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Masukkan catatan bila diperlukan..."></textarea>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" onclick="closeConfirmModal()" class="px-4 py-2 text-sm font-medium rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="button" id="confirm-modal-submit" class="px-4 py-2 text-sm font-semibold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">Ya, Sahkan</button>
            </div>
        </div>
    </div>

    <script>
        let pendingConfirmForm = null;
        let pendingNoteInput = null;
        let pendingRequireNote = false;

        function openConfirmModal({ formId, title, message, submitLabel = 'Ya, Sahkan', showNote = false, requireNote = false, noteFieldName = 'note' }) {
            pendingConfirmForm = document.getElementById(formId);
            pendingRequireNote = requireNote;

            document.getElementById('confirm-modal-title').textContent = title;
            document.getElementById('confirm-modal-message').textContent = message;
            document.getElementById('confirm-modal-submit').textContent = submitLabel;

            const noteWrap = document.getElementById('confirm-modal-note-wrap');
            const noteInput = document.getElementById('confirm-modal-note');
            noteInput.value = '';
            pendingNoteInput = pendingConfirmForm.querySelector(`[name="${noteFieldName}"]`);

            if (showNote) {
                noteWrap.classList.remove('hidden');
            } else {
                noteWrap.classList.add('hidden');
            }

            const modal = document.getElementById('confirm-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeConfirmModal() {
            const modal = document.getElementById('confirm-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            pendingConfirmForm = null;
        }

        document.getElementById('confirm-modal-submit')?.addEventListener('click', function () {
            if (!pendingConfirmForm) return;
            const noteVal = document.getElementById('confirm-modal-note').value.trim();
            if (pendingRequireNote && noteVal === '') {
                alert('Catatan wajib diisi.');
                return;
            }
            if (pendingNoteInput) {
                pendingNoteInput.value = noteVal;
            }
            pendingConfirmForm.submit();
        });
    </script>
</body>
</html>
