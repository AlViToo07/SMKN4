<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — DigiKBM</title>
    <script>
        try {
            if (localStorage.getItem('simpj_sidebar_collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
            if (localStorage.getItem('simpj_text_scale') === 'large') {
                document.documentElement.classList.add('text-scale-large');
            }
            if (localStorage.getItem('simpj_theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page text-n-900 antialiased min-h-screen flex flex-col overflow-x-clip">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
        Lewati ke konten utama
    </a>

    @guest
        @yield('guest_background')

        <header class="relative z-20 bg-surface/95 backdrop-blur-md border-b border-n-200">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('login') }}" class="flex items-center gap-3 font-bold text-n-900 tracking-tight">
                    <img src="{{ asset('images/logo-smkn4.png') }}" alt="Logo SMK Negeri 4 Malang" width="32" height="42" class="h-11 w-auto max-w-9 object-contain shrink-0">
                    <div class="leading-tight">
                        <div class="text-base font-bold">DigiKBM</div>
                        <div class="text-sm font-medium text-n-600">Digitalisasi Kegiatan Belajar Mengajar</div>
                    </div>
                </a>
                <div class="flex items-center gap-2.5">
                    <span class="hidden sm:inline-flex items-center gap-2 rounded-full bg-n-100 border border-n-200 px-3.5 py-1.5 text-sm font-medium text-n-800">
                        <x-icon name="lock" class="size-4 text-brand-700" />
                        <span>Portal Staf &amp; Guru</span>
                    </span>
                    <button type="button" data-theme-toggle aria-pressed="false" aria-label="Beralih ke mode gelap" title="Ubah tema tampilan (Terang / Gelap)"
                        class="btn-interactive min-h-11 inline-flex items-center justify-center gap-2 rounded-[var(--radius-control)] border border-n-300 bg-surface px-3 py-1.5 text-sm font-semibold text-n-800 hover:bg-n-50 cursor-pointer shrink-0">
                        <x-icon name="moon" data-theme-icon-dark class="size-4.5 text-brand-700" />
                        <x-icon name="sun" data-theme-icon-light class="hidden size-4.5 text-accent-700" />
                        <span data-theme-label class="hidden sm:inline">Gelap</span>
                    </button>
                </div>
            </div>
        </header>

        <main id="main-content" class="relative z-10 flex-1 flex flex-col justify-center max-w-5xl w-full mx-auto px-4 sm:px-6 py-8">
            <x-toast />
            @yield('content')
        </main>
    @endguest

    @auth
        @php
            $user = auth()->user();
            $isGuru = $user->hasRole('guru');

            $shellSemester = $currentShellSemester
                ?? $semester
                ?? ($kpi['semester'] ?? null)
                ?? (isset($semesters) && $semesters instanceof \Illuminate\Support\Collection ? $semesters->firstWhere('is_current', true) : null);

            if ($shellSemester) {
                $ayName = $shellSemester->academicYear
                    ? $shellSemester->academicYear->name . ' · '
                    : '';
                $semesterBadgeText = $ayName . 'Sem. ' . $shellSemester->name;
            } else {
                $semesterBadgeText = 'Semester Aktif';
            }

            $roleLabels = [
                'guru' => 'Guru Pengajar',
                'waka_kurikulum' => 'Waka Kurikulum',
                'kepsek' => 'Kepala Sekolah',
                'admin' => 'Administrator',
            ];
            $displayRoles = $user->getRoleNames()
                ->map(fn ($r) => $roleLabels[$r] ?? $r)
                ->implode(' · ') ?: 'Belum Ada Peran';

            $userParts = preg_split('/\s+/', trim($user->name)) ?: [];
            $userInitials = collect($userParts)->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
            $validationBadgeCount = isset($pendingValidations) ? (int) $pendingValidations : 0;
            $correctionBadgeCount = isset($pendingCorrections) ? (int) $pendingCorrections : 0;
        @endphp

        <div class="app-sidebar-shell">
            {{-- SIDEBAR KIRI DESKTOP (Bisa Collapse untuk Semua Peran) --}}
            <aside id="desktop-sidebar" aria-label="Navigasi utama" class="hidden lg:flex lg:flex-col bg-surface text-n-900 border-r border-n-200 sticky top-0 h-screen z-30">
                <div class="px-4 h-16 flex items-center justify-between gap-2 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                        <img src="{{ asset('images/logo-smkn4.png') }}" alt="Logo SMK Negeri 4 Malang" width="32" height="42" class="h-11 w-auto max-w-9 object-contain shrink-0">
                        <div class="sidebar-brand-text leading-tight min-w-0">
                            <div class="font-display text-base font-bold tracking-tight truncate text-n-900">DigiKBM</div>
                            <div class="text-xs text-n-600 truncate" title="Digitalisasi Kegiatan Belajar Mengajar">Digitalisasi Kegiatan Belajar Mengajar</div>
                        </div>
                    </a>
                </div>

                <div class="px-4 pb-3 space-y-3 border-b border-n-200">
                    <div class="brand-strip" aria-hidden="true"><span></span><span></span><span></span></div>
                    <div class="sidebar-semester-chip flex items-center gap-2 rounded-[8px] border border-n-200 bg-n-50 px-3 py-2 text-sm text-n-800">
                        <x-icon name="calendar" class="size-4 text-brand-700 shrink-0" />
                        <span class="truncate font-medium">{{ $semesterBadgeText }}</span>
                    </div>
                </div>

                <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-4 space-y-1 text-[0.9375rem]">
                    <div class="sidebar-section-title px-3 pb-1 text-sm font-semibold text-n-600">
                        Menu Utama
                    </div>

                    <a href="{{ route('dashboard') }}"
                        @if(request()->routeIs('dashboard')) aria-current="page" @endif
                        class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                        <x-icon name="home" class="size-5 shrink-0" />
                        <span class="sidebar-label truncate">Dashboard</span>
                        <x-tooltip text="Dashboard" class="absolute left-full ml-3" />
                    </a>

                    @hasanyrole('guru|waka_kurikulum|kepsek')
                        <a href="{{ route('journals.index') }}"
                            @if(request()->routeIs('journals.index', 'journals.edit', 'journals.show')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('journals.index', 'journals.edit', 'journals.show') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="book" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Jurnal Pembelajaran</span>
                            <x-tooltip text="Jurnal Pembelajaran" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('journals.archive') }}"
                            @if(request()->routeIs('journals.archive*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('journals.archive*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="search" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Arsip Jurnal</span>
                            <x-tooltip text="Arsip Jurnal" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('cocurricular.index') }}"
                            @if(request()->routeIs('cocurricular.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('cocurricular.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="users" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Kokurikuler</span>
                            <x-tooltip text="Kokurikuler" class="absolute left-full ml-3" />
                        </a>
                    @endhasanyrole

                    @role('guru')
                        <a href="{{ route('journals.create') }}"
                            @if(request()->routeIs('journals.create')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('journals.create') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="plus" class="size-5 shrink-0 text-brand-700" />
                            <span class="sidebar-label truncate">Buat Jurnal Baru</span>
                            <x-tooltip text="Buat Jurnal Baru" class="absolute left-full ml-3" />
                        </a>
                    @endrole

                    @hasanyrole('waka_kurikulum|kepsek')
                        <div class="sidebar-section-title pt-4 pb-1 px-3 text-sm font-semibold text-n-600">
                            Pemantauan
                        </div>

                        <a href="{{ route('journals.validation') }}"
                            @if(request()->routeIs('journals.validation')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center justify-between gap-2 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('journals.validation') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <x-icon name="check-double" class="size-5 shrink-0" />
                                <span class="sidebar-label truncate">Validasi Jurnal</span>
                            </span>
                            @if ($validationBadgeCount > 0)
                                <span class="sidebar-label rounded-full bg-accent-500 px-2 py-0.5 text-sm font-bold text-n-900 num-tabular">{{ $validationBadgeCount }}</span>
                                <span class="sidebar-collapsed-dot absolute top-2 right-2 size-2.5 rounded-full bg-accent-500" aria-hidden="true"></span>
                            @endif
                            <x-tooltip text="Validasi Jurnal{{ $validationBadgeCount > 0 ? ' (' . $validationBadgeCount . ')' : '' }}" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('monitoring.teachers') }}"
                            @if(request()->routeIs('monitoring.teachers*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('monitoring.teachers*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="chart" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Kinerja Guru</span>
                            <x-tooltip text="Kinerja Guru" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('monitoring.perwalian') }}"
                            @if(request()->routeIs('monitoring.perwalian*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('monitoring.perwalian*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="users" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Kinerja Perwalian</span>
                            <x-tooltip text="Kinerja Perwalian" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('monitoring.cocurricular') }}"
                            @if(request()->routeIs('monitoring.cocurricular*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('monitoring.cocurricular*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="calendar" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Kinerja Kokurikuler</span>
                            <x-tooltip text="Kinerja Kokurikuler" class="absolute left-full ml-3" />
                        </a>
                    @endhasanyrole

                    @hasanyrole('guru|waka_kurikulum|kepsek')
                        <div class="sidebar-section-title pt-4 pb-1 px-3 text-sm font-semibold text-n-600">
                            Koreksi &amp; Tindak Lanjut
                        </div>

                        <a href="{{ route('corrections.index') }}"
                            @if(request()->routeIs('corrections.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center justify-between gap-2 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('corrections.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <x-icon name="inbox" class="size-5 shrink-0" />
                                <span class="sidebar-label truncate">Permintaan Koreksi</span>
                            </span>
                            @role('waka_kurikulum')
                                @if ($correctionBadgeCount > 0)
                                    <span class="sidebar-label rounded-full bg-accent-500 px-2 py-0.5 text-sm font-bold text-n-900 num-tabular">{{ $correctionBadgeCount }}</span>
                                @endif
                            @endrole
                            <x-tooltip text="Permintaan Koreksi" class="absolute left-full ml-3" />
                        </a>
                    @endhasanyrole

                    @role('admin')
                        <div class="sidebar-section-title pt-4 pb-1 px-3 text-sm font-semibold text-n-600">
                            Data Master
                        </div>

                        <a href="{{ route('admin.academic.index') }}"
                            @if(request()->routeIs('admin.academic.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.academic.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="calendar" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Akademik &amp; Libur</span>
                            <x-tooltip text="Akademik &amp; Libur" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('admin.teachers.index') }}"
                            @if(request()->routeIs('admin.teachers.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.teachers.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="users" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Data Guru</span>
                            <x-tooltip text="Data Guru" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('admin.class-groups.index') }}"
                            @if(request()->routeIs('admin.class-groups.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.class-groups.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="db" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Rombongan Belajar</span>
                            <x-tooltip text="Rombongan Belajar" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('admin.subjects.index') }}"
                            @if(request()->routeIs('admin.subjects.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.subjects.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="book" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Mata Pelajaran</span>
                            <x-tooltip text="Mata Pelajaran" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('admin.schedules.index') }}"
                            @if(request()->routeIs('admin.schedules.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.schedules.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="clock" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Jadwal Blok</span>
                            <x-tooltip text="Jadwal Blok" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('admin.cocurricular-activities.index') }}"
                            @if(request()->routeIs('admin.cocurricular-activities.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.cocurricular-activities.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="users" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Kegiatan Kokurikuler</span>
                            <x-tooltip text="Kegiatan Kokurikuler" class="absolute left-full ml-3" />
                        </a>

                        <div class="sidebar-section-title pt-4 pb-1 px-3 text-sm font-semibold text-n-600">
                            Pengguna &amp; Import
                        </div>

                        <a href="{{ route('admin.users.index') }}"
                            @if(request()->routeIs('admin.users.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.users.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="key" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Akun &amp; Peran</span>
                            <x-tooltip text="Akun &amp; Peran" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('admin.imports.index') }}"
                            @if(request()->routeIs('admin.imports.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.imports.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="sheet" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Import Excel</span>
                            <x-tooltip text="Import Excel" class="absolute left-full ml-3" />
                        </a>

                        <a href="{{ route('admin.login-backgrounds.index') }}"
                            @if(request()->routeIs('admin.login-backgrounds.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('admin.login-backgrounds.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="image" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Background Login</span>
                            <x-tooltip text="Background Login" class="absolute left-full ml-3" />
                        </a>
                    @endrole

                    @hasanyrole('waka_kurikulum|kepsek|admin')
                        <div class="sidebar-section-title pt-4 pb-1 px-3 text-sm font-semibold text-n-600">
                            Audit
                        </div>

                        <a href="{{ route('logs.index') }}"
                            @if(request()->routeIs('logs.*')) aria-current="page" @endif
                            class="sidebar-nav-item relative min-h-12 flex items-center gap-3 rounded-[8px] px-3 py-2.5 font-semibold transition-colors duration-150 {{ request()->routeIs('logs.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                            <x-icon name="list" class="size-5 shrink-0" />
                            <span class="sidebar-label truncate">Log Audit &amp; Sah</span>
                            <x-tooltip text="Log Audit &amp; Sah" class="absolute left-full ml-3" />
                        </a>
                    @endhasanyrole
                </nav>

                {{-- Tombol Toggle Collapse Sidebar --}}
                <div class="p-3 border-t border-n-200 shrink-0">
                    <button type="button" id="sidebar-collapse-btn" aria-controls="desktop-sidebar" aria-expanded="true"
                        class="sidebar-nav-item relative w-full min-h-11 flex items-center gap-3 rounded-[10px] border border-n-300 bg-surface px-3 py-2 text-sm font-semibold text-n-700 hover:bg-n-50 hover:text-n-900 cursor-pointer transition-colors duration-150">
                        <x-icon name="chevrons-left" class="sidebar-toggle-icon size-5 shrink-0 transition-transform duration-200" />
                        <span id="sidebar-collapse-label" class="sidebar-label truncate">Ciutkan menu</span>
                        <x-tooltip text="Buka / Ciutkan menu (pintasan [)" class="absolute left-full ml-3" />
                    </button>
                </div>
            </aside>

            {{-- KOLOM KANAN: TOPBAR + KONTEKS HALAMAN + KONTEN UTAMA --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="bg-surface border-b border-n-200 sticky top-0 z-20">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <button type="button" data-drawer-open aria-controls="mobile-nav-drawer" aria-expanded="false" aria-label="Buka menu navigasi"
                                class="lg:hidden min-h-12 min-w-12 inline-flex items-center justify-center rounded-[10px] border border-n-300 bg-surface text-n-900 hover:bg-n-50 cursor-pointer">
                                <x-icon name="menu" class="size-6" />
                            </button>

                            <a href="{{ route('dashboard') }}" class="lg:hidden flex items-center gap-2.5 min-w-0">
                                <img src="{{ asset('images/logo-smkn4.png') }}" alt="Logo DigiKBM" width="28" height="37" class="h-9 w-auto max-w-8 object-contain shrink-0">
                                <span class="font-bold text-base text-n-900 truncate">DigiKBM</span>
                            </a>

                            <div class="hidden lg:flex items-center gap-2.5 min-w-0 text-sm text-n-600">
                                <span class="font-semibold text-n-900 truncate">@yield('title', 'DigiKBM')</span>
                                <span aria-hidden="true" class="text-n-400">&bull;</span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 border border-brand-200 px-3 py-1 text-sm font-medium text-brand-900">
                                    <x-icon name="calendar" class="size-4 text-brand-700" />
                                    <span>{{ $semesterBadgeText }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Tombol Mode Terang/Gelap + Menu Pengguna (Berlaku untuk Seluruh Role) --}}
                        <div class="relative flex items-center gap-2 shrink-0">
                            <button type="button" data-theme-toggle aria-pressed="false" aria-label="Beralih ke mode gelap" title="Ubah tema tampilan (Terang / Gelap)"
                                class="btn-interactive min-h-12 md:min-h-11 inline-flex items-center justify-center gap-2 rounded-[var(--radius-control)] border border-n-300 bg-surface px-3 py-1.5 text-sm font-semibold text-n-800 hover:bg-n-50 cursor-pointer shrink-0">
                                <x-icon name="moon" data-theme-icon-dark class="size-4.5 text-brand-700" />
                                <x-icon name="sun" data-theme-icon-light class="hidden size-4.5 text-accent-700" />
                                <span data-theme-label class="hidden sm:inline">Gelap</span>
                            </button>

                            <button type="button" data-user-menu-btn aria-haspopup="true" aria-expanded="false" aria-controls="user-menu-panel"
                                class="min-h-12 md:min-h-11 inline-flex items-center gap-2.5 rounded-[var(--radius-control)] border border-n-300 bg-surface px-3 py-1.5 text-left hover:bg-n-50 cursor-pointer transition-colors duration-150">
                                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white">
                                    {{ $userInitials ?: 'ST' }}
                                </span>
                                <div class="hidden sm:block leading-tight min-w-0 max-w-44">
                                    <div class="text-sm font-semibold text-n-900 truncate">{{ $user->name }}</div>
                                    <div class="text-sm text-n-600 truncate">{{ $displayRoles }}</div>
                                </div>
                                <x-icon name="chev-down" class="size-4 text-n-600 shrink-0" />
                            </button>

                            <div id="user-menu-panel" role="menu" aria-label="Menu pengguna dan aksesibilitas"
                                class="hidden ui-fade-in absolute right-0 top-full mt-2 w-72 rounded-[var(--radius-card)] border border-n-200 bg-surface p-4 shadow-[var(--shadow-elevated)] z-40 space-y-4">
                                <div class="pb-3 border-b border-n-200 space-y-1">
                                    <div class="text-base font-bold text-n-900">{{ $user->name }}</div>
                                    <div class="text-sm text-n-600">{{ $displayRoles }}</div>
                                    <div class="text-sm font-medium text-brand-800">{{ $semesterBadgeText }}</div>
                                </div>

                                <div class="space-y-2">
                                    <div class="flex items-center gap-2 text-sm font-semibold text-n-800">
                                        <x-icon name="text-size" class="size-4 text-brand-700" />
                                        <span>Ukuran Teks Tampilan</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" data-text-scale="normal" aria-pressed="true"
                                            class="min-h-11 rounded-[10px] border px-3 py-2 text-sm font-semibold cursor-pointer transition-colors">
                                            Normal
                                        </button>
                                        <button type="button" data-text-scale="large" aria-pressed="false"
                                            class="min-h-11 rounded-[10px] border px-3 py-2 text-sm font-semibold cursor-pointer transition-colors">
                                            Besar (+12%)
                                        </button>
                                    </div>
                                </div>

                                <div class="pt-2 border-t border-n-200 space-y-2">
                                    <a href="{{ route('profile.password.edit') }}"
                                        class="btn-interactive w-full min-h-11 inline-flex items-center justify-center gap-2 rounded-[10px] border border-n-300 bg-surface px-4 py-2 text-sm font-semibold text-n-800 hover:bg-n-50">
                                        <x-icon name="key" class="size-4.5 text-brand-700" />
                                        <span>Ubah Kata Sandi</span>
                                    </a>

                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="btn-interactive w-full min-h-11 inline-flex items-center justify-center gap-2 rounded-[10px] border border-danger-600 bg-surface px-4 py-2 text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                                            <x-icon name="logout" class="size-4.5" />
                                            <span>Keluar dari Akun</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                {{-- Drawer Navigasi Mobile/Tablet (< 1024px) --}}
                <div id="mobile-nav-drawer" class="hidden fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu navigasi">
                    <div class="drawer-backdrop fixed inset-0 bg-n-900/60 opacity-0 transition-opacity duration-200" data-drawer-close></div>
                    <div class="drawer-panel relative z-10 w-80 max-w-[85vw] h-full bg-surface text-n-900 flex flex-col shadow-[var(--shadow-elevated)] -translate-x-full transition-transform duration-200 ease-out">
                        <div class="px-4 h-16 flex items-center justify-between gap-3 border-b border-n-200">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <img src="{{ asset('images/logo-smkn4.png') }}" alt="" width="28" height="37" class="h-9 w-auto max-w-8 object-contain shrink-0">
                                <span class="font-display font-bold text-base truncate">Menu DigiKBM</span>
                            </span>
                            <button type="button" data-drawer-close aria-label="Tutup menu" class="min-h-12 min-w-12 inline-flex items-center justify-center rounded-lg text-n-700 hover:bg-n-100 cursor-pointer">
                                <x-icon name="x" class="size-5" />
                            </button>
                        </div>

                        <div class="px-4 py-3 border-b border-n-200 text-sm text-n-700 space-y-1">
                            <div class="font-bold text-n-900">{{ $user->name }}</div>
                            <div>{{ $displayRoles }}</div>
                            <div class="text-brand-800 font-semibold">{{ $semesterBadgeText }}</div>
                            <div class="brand-strip mt-2" aria-hidden="true"><span></span><span></span><span></span></div>
                        </div>

                        <nav class="flex-1 overflow-y-auto p-3 space-y-1 text-base">
                            <a href="{{ route('dashboard') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                <x-icon name="home" class="size-5" /><span>Dashboard</span>
                            </a>

                            @hasanyrole('guru|waka_kurikulum|kepsek')
                                <a href="{{ route('journals.index') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('journals.*') && !request()->routeIs('journals.validation', 'journals.create', 'journals.archive*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="book" class="size-5" /><span>Jurnal Pembelajaran</span>
                                </a>
                                <a href="{{ route('journals.archive') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('journals.archive*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="search" class="size-5" /><span>Arsip Jurnal</span>
                                </a>
                                <a href="{{ route('cocurricular.index') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('cocurricular.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="users" class="size-5" /><span>Kokurikuler</span>
                                </a>
                            @endhasanyrole

                            @role('guru')
                                <a href="{{ route('journals.create') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('journals.create') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="plus" class="size-5" /><span>Buat Jurnal Baru</span>
                                </a>
                            @endrole

                            @hasanyrole('waka_kurikulum|kepsek')
                                <a href="{{ route('journals.validation') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('journals.validation') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="check-double" class="size-5" /><span>Validasi Jurnal</span>
                                </a>
                                <a href="{{ route('monitoring.teachers') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('monitoring.teachers*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="chart" class="size-5" /><span>Kinerja Guru</span>
                                </a>
                                <a href="{{ route('monitoring.perwalian') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('monitoring.perwalian*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="users" class="size-5" /><span>Kinerja Perwalian</span>
                                </a>
                                <a href="{{ route('monitoring.cocurricular') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('monitoring.cocurricular*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="calendar" class="size-5" /><span>Kinerja Kokurikuler</span>
                                </a>
                            @endhasanyrole

                            @hasanyrole('guru|waka_kurikulum|kepsek')
                                <a href="{{ route('corrections.index') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('corrections.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="inbox" class="size-5" /><span>Permintaan Koreksi</span>
                                </a>
                            @endhasanyrole

                            @hasanyrole('waka_kurikulum|kepsek|admin')
                                <a href="{{ route('logs.index') }}" class="min-h-12 flex items-center gap-3 rounded-[8px] px-3.5 py-2.5 font-semibold {{ request()->routeIs('logs.*') ? 'bg-brand-50 text-brand-900 border-l-4 border-brand-700' : 'text-n-700 hover:bg-n-50 hover:text-n-900' }}">
                                    <x-icon name="list" class="size-5" /><span>Log Audit &amp; Sah</span>
                                </a>
                            @endhasanyrole

                            @role('admin')
                                <div class="pt-3 pb-1 px-3 text-sm font-semibold text-n-600">Data Master</div>
                                <a href="{{ route('admin.academic.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="calendar" class="size-5" /><span>Akademik &amp; Libur</span></a>
                                <a href="{{ route('admin.teachers.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="users" class="size-5" /><span>Data Guru</span></a>
                                <a href="{{ route('admin.class-groups.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="db" class="size-5" /><span>Rombongan Belajar</span></a>
                                <a href="{{ route('admin.subjects.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="book" class="size-5" /><span>Mata Pelajaran</span></a>
                                <a href="{{ route('admin.schedules.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="clock" class="size-5" /><span>Jadwal Blok</span></a>
                                <a href="{{ route('admin.cocurricular-activities.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="users" class="size-5" /><span>Kegiatan Kokurikuler</span></a>
                                <div class="pt-3 pb-1 px-3 text-sm font-semibold text-n-600">Pengguna &amp; Import</div>
                                <a href="{{ route('admin.users.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="key" class="size-5" /><span>Akun &amp; Peran</span></a>
                                <a href="{{ route('admin.imports.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="sheet" class="size-5" /><span>Import Excel</span></a>
                                <a href="{{ route('admin.login-backgrounds.index') }}" class="min-h-12 flex items-center gap-3 rounded-[10px] px-3.5 py-2.5 text-n-700 hover:bg-n-50 hover:text-n-900"><x-icon name="image" class="size-5" /><span>Background Login</span></a>
                            @endrole
                        </nav>
                    </div>
                </div>

                <main id="main-content" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 {{ $isGuru ? 'pb-28 md:pb-10' : '' }}">
                    <x-toast />
                    @yield('content')
                </main>
            </div>
        </div>

        {{-- Navigasi Bawah Mobile untuk Guru (4 Menu Utama, Target Sentuh >= 48px) --}}
        @if ($isGuru)
            <nav aria-label="Navigasi bawah guru" class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-surface border-t border-n-200 shadow-[0_-4px_14px_rgb(27_36_48/0.08)]">
                <div class="grid grid-cols-4 min-h-16">
                    <a href="{{ route('dashboard') }}" class="bottom-nav-link min-h-12 flex flex-col items-center justify-center gap-1 py-2 text-sm font-semibold {{ request()->routeIs('dashboard') ? 'text-brand-700' : 'text-n-700' }}">
                        <x-icon name="home" class="size-5" />
                        <span>Beranda</span>
                    </a>
                    <a href="{{ route('journals.index') }}" class="bottom-nav-link min-h-12 flex flex-col items-center justify-center gap-1 py-2 text-sm font-semibold {{ request()->routeIs('journals.index', 'journals.edit', 'journals.show', 'cocurricular.*') ? 'text-brand-700' : 'text-n-700' }}">
                        <x-icon name="book" class="size-5" />
                        <span>Jurnal</span>
                    </a>
                    <a href="{{ route('journals.create') }}" class="bottom-nav-link min-h-12 flex flex-col items-center justify-center gap-1 py-1.5 text-sm font-bold text-brand-700">
                        <span class="inline-flex items-center justify-center size-8 rounded-full bg-brand-700 text-white shadow-xs">
                            <x-icon name="plus" class="size-4.5" />
                        </span>
                        <span>Isi Baru</span>
                    </a>
                    <a href="{{ route('corrections.index') }}" class="bottom-nav-link min-h-12 flex flex-col items-center justify-center gap-1 py-2 text-sm font-semibold {{ request()->routeIs('corrections.*') ? 'text-brand-700' : 'text-n-700' }}">
                        <x-icon name="inbox" class="size-5" />
                        <span>Koreksi</span>
                    </a>
                </div>
            </nav>
        @endif
    @endauth

    {{-- Modal Konfirmasi Global (Sah, Validasi, Kembalikan, Setujui/Tolak, Soft-Delete) --}}
    <x-modal id="confirm-modal" title="Konfirmasi Pengesahan">
        <div class="flex items-start justify-between gap-3">
            <h3 id="confirm-modal-title" class="text-xl font-bold text-n-900">Konfirmasi Pengesahan</h3>
            <button type="button" onclick="closeConfirmModal()" aria-label="Tutup dialog"
                class="min-h-11 min-w-11 -mr-2 -mt-2 inline-flex items-center justify-center rounded-full text-n-600 hover:bg-n-100 hover:text-n-900 cursor-pointer">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <div id="confirm-modal-summary" class="hidden mt-3 rounded-[10px] bg-n-50 border border-n-200 px-4 py-3 text-sm font-semibold text-n-900"></div>

        <p id="confirm-modal-message" class="mt-3 text-base text-n-700 leading-relaxed"></p>

        <div id="confirm-modal-legal" class="hidden mt-4 rounded-[10px] border border-brand-200 bg-brand-50 p-3.5 text-sm text-brand-900 leading-relaxed flex items-start gap-2.5">
            <x-icon name="shield-check" class="size-5 text-brand-700 shrink-0 mt-0.5" />
            <div>
                <span class="font-semibold">Bukti Pengesahan Digital:</span>
                Tindakan ini dicatat permanen ke log audit beserta <strong>nama lengkap, peran, alamat IP, waktu server, dan hash SHA-256</strong> isi jurnal.
            </div>
        </div>

        <div id="confirm-modal-note-wrap" class="mt-4 hidden space-y-2">
            <label id="confirm-modal-note-label" for="confirm-modal-note" class="block text-[0.9375rem] font-semibold text-n-800">Catatan</label>
            <textarea id="confirm-modal-note" rows="3" class="w-full rounded-[10px] border-[1.5px] border-n-400 bg-surface px-3.5 py-2.5 text-base text-n-900 placeholder:text-n-500 focus:border-brand-600" placeholder="Masukkan catatan bila diperlukan..."></textarea>
            <p id="confirm-modal-note-error" role="alert" class="hidden text-sm font-semibold text-danger-700"></p>
        </div>

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <button type="button" onclick="closeConfirmModal()" class="btn-interactive min-h-12 md:min-h-11 px-4 py-2.5 text-[0.9375rem] font-semibold rounded-[10px] border border-n-400 bg-surface text-n-800 hover:bg-n-50 cursor-pointer">
                Batal
            </button>
            <button type="button" id="confirm-modal-submit" class="btn-interactive min-h-12 md:min-h-11 px-5 py-2.5 text-[0.9375rem] font-semibold rounded-[var(--radius-control)] border border-brand-700 bg-brand-700 text-white hover:bg-brand-800 cursor-pointer">
                Ya, Sahkan
            </button>
        </div>
    </x-modal>
</body>
</html>
