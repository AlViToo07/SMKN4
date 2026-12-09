<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIMPJ') — SMKN 4</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page text-n-900 antialiased min-h-screen flex flex-col overflow-x-clip">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-surface focus:shadow-lg">
        Lewati ke konten utama
    </a>

    @guest
        <header class="bg-surface border-b border-n-200">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                <a href="{{ route('login') }}" class="flex items-center gap-3 font-bold text-n-900 tracking-tight">
                    <span class="inline-flex items-center justify-center size-9 rounded-[10px] bg-brand-700 text-surface text-sm font-bold shadow-xs">S4</span>
                    <div class="leading-tight">
                        <div class="text-base font-bold">SIMPJ SMKN 4</div>
                        <div class="text-[11px] font-medium text-n-500">Repositori Jurnal Pembelajaran</div>
                    </div>
                </a>
                <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-n-100 px-3 py-1 text-xs font-medium text-n-700">
                    <x-icon name="lock" class="size-3.5 text-brand-700" />
                    <span>Portal Staf &amp; Guru</span>
                </span>
            </div>
        </header>

        <main id="main-content" class="flex-1 flex flex-col justify-center max-w-5xl w-full mx-auto px-4 sm:px-6 py-8">
            <x-toast />
            @yield('content')
        </main>
    @endguest

    @auth
        @php
            $user = auth()->user();
            $useSidebarLayout = $user->hasAnyRole(['waka_kurikulum', 'kepsek', 'admin']);

            $shellSemester = $semester
                ?? ($kpi['semester'] ?? null)
                ?? (isset($semesters) && $semesters instanceof \Illuminate\Support\Collection ? $semesters->firstWhere('is_current', true) : null);

            if ($shellSemester) {
                $ayName = $shellSemester->relationLoaded('academicYear') && $shellSemester->academicYear
                    ? $shellSemester->academicYear->name . ' · '
                    : '';
                $semesterBadgeText = $ayName . 'Sem. ' . $shellSemester->name;
            } else {
                $semesterBadgeText = 'Tahun Ajaran Aktif';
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
        @endphp

        @if ($useSidebarLayout)
            {{-- SHELL DESKTOP-FIRST: WAKA KURIKULUM, KEPSEK, ADMIN --}}
            <div class="min-h-screen flex flex-col lg:grid lg:grid-cols-[256px_1fr]">
                {{-- Desktop Sidebar --}}
                <aside aria-label="Navigasi utama" class="hidden lg:flex lg:flex-col bg-brand-900 text-surface border-r border-brand-800 sticky top-0 h-screen">
                    <div class="px-5 h-16 flex items-center gap-3 border-b border-brand-800 shrink-0">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                            <span class="inline-flex items-center justify-center size-9 rounded-[10px] bg-surface/15 text-surface text-sm font-bold border border-surface/20 shrink-0">S4</span>
                            <div class="leading-tight min-w-0">
                                <div class="text-sm font-bold tracking-tight truncate">SIMPJ SMKN 4</div>
                                <div class="text-[11px] text-brand-200 truncate">Repositori Jurnal</div>
                            </div>
                        </a>
                    </div>

                    <div class="px-4 py-3 border-b border-brand-800/80">
                        <div class="flex items-center gap-2 rounded-[10px] bg-brand-800/70 px-3 py-2 text-xs text-brand-100">
                            <x-icon name="calendar" class="size-3.5 text-brand-200 shrink-0" />
                            <span class="truncate font-medium">{{ $semesterBadgeText }}</span>
                        </div>
                    </div>

                    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                        <a href="{{ route('dashboard') }}"
                            class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                            <x-icon name="home" class="size-4.5" />
                            <span>Dashboard</span>
                        </a>

                        @hasanyrole('guru|waka_kurikulum|kepsek')
                            <a href="{{ route('journals.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('journals.index', 'journals.edit', 'journals.create', 'journals.show') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="book" class="size-4.5" />
                                <span>Jurnal Pembelajaran</span>
                            </a>
                        @endhasanyrole

                        @role('guru')
                            <a href="{{ route('journals.create') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('journals.create') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="plus" class="size-4.5" />
                                <span>Buat Jurnal Baru</span>
                            </a>
                        @endrole

                        @hasanyrole('waka_kurikulum|kepsek')
                            <a href="{{ route('journals.validation') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('journals.validation') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="shield-check" class="size-4.5" />
                                <span>Validasi Jurnal</span>
                            </a>
                            <a href="{{ route('monitoring.teachers') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('monitoring.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="chart" class="size-4.5" />
                                <span>Kinerja Guru</span>
                            </a>
                        @endhasanyrole

                        @hasanyrole('guru|waka_kurikulum|kepsek')
                            <a href="{{ route('corrections.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('corrections.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="inbox" class="size-4.5" />
                                <span>Permintaan Koreksi</span>
                            </a>
                        @endhasanyrole

                        @hasanyrole('waka_kurikulum|kepsek|admin')
                            <a href="{{ route('logs.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('logs.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="list" class="size-4.5" />
                                <span>Log Audit &amp; Sah</span>
                            </a>
                        @endhasanyrole

                        @role('admin')
                            <div class="pt-4 pb-1 px-3 text-[11px] font-bold uppercase tracking-wider text-brand-200">
                                Master Data &amp; Import
                            </div>
                            <a href="{{ route('admin.academic.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('admin.academic.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="calendar" class="size-4.5" />
                                <span>Akademik &amp; Libur</span>
                            </a>
                            <a href="{{ route('admin.teachers.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('admin.teachers.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="users" class="size-4.5" />
                                <span>Data Guru</span>
                            </a>
                            <a href="{{ route('admin.class-groups.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('admin.class-groups.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="db" class="size-4.5" />
                                <span>Rombongan Belajar</span>
                            </a>
                            <a href="{{ route('admin.subjects.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('admin.subjects.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="book" class="size-4.5" />
                                <span>Mata Pelajaran</span>
                            </a>
                            <a href="{{ route('admin.schedules.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('admin.schedules.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="clock" class="size-4.5" />
                                <span>Jadwal Blok</span>
                            </a>
                            <a href="{{ route('admin.users.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="key" class="size-4.5" />
                                <span>Akun &amp; Peran</span>
                            </a>
                            <a href="{{ route('admin.imports.index') }}"
                                class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 font-medium transition-colors {{ request()->routeIs('admin.imports.*') ? 'bg-surface text-brand-900 font-semibold shadow-xs' : 'text-brand-100 hover:bg-brand-800' }}">
                                <x-icon name="sheet" class="size-4.5" />
                                <span>Import Excel</span>
                            </a>
                        @endrole
                    </nav>

                    <div class="p-4 border-t border-brand-800 space-y-3 shrink-0">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-surface border border-brand-500">
                                {{ $userInitials ?: 'ST' }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-semibold text-surface truncate">{{ $user->name }}</div>
                                <div class="text-[11px] text-brand-200 truncate">{{ $displayRoles }}</div>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full min-h-11 inline-flex items-center justify-center gap-2 rounded-[10px] border border-brand-700 bg-brand-800/70 px-3 py-2 text-xs font-semibold text-surface hover:bg-brand-700 cursor-pointer transition-colors">
                                <x-icon name="logout" class="size-4" />
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </aside>

                {{-- Mobile Topbar + Drawer + Main Content --}}
                <div class="flex-1 flex flex-col min-w-0">
                    <header class="lg:hidden bg-surface border-b border-n-200 sticky top-0 z-30">
                        <div class="px-4 h-16 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <button type="button" data-drawer-open aria-controls="mobile-nav-drawer" aria-expanded="false" aria-label="Buka menu navigasi"
                                    class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-[10px] border border-n-300 bg-surface text-n-800 hover:bg-n-50 cursor-pointer">
                                    <x-icon name="menu" class="size-5" />
                                </button>
                                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 min-w-0">
                                    <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-700 text-surface text-xs font-bold shrink-0">S4</span>
                                    <span class="font-bold text-sm text-n-900 truncate">SIMPJ SMKN 4</span>
                                </a>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="hidden sm:inline-flex items-center rounded-full bg-brand-50 border border-brand-100 px-2.5 py-1 text-[11px] font-semibold text-brand-800">
                                    {{ $semesterBadgeText }}
                                </span>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="min-h-11 inline-flex items-center gap-1.5 rounded-[10px] border border-n-400 px-3 py-2 text-xs font-semibold text-n-800 hover:bg-n-50 cursor-pointer">
                                        <x-icon name="logout" class="size-3.5" />
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </header>

                    {{-- Slide-over Drawer (Mobile Leadership/Admin) --}}
                    <div id="mobile-nav-drawer" class="hidden fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu navigasi">
                        <div class="fixed inset-0 bg-n-900/55" data-drawer-close></div>
                        <div class="relative z-10 w-72 max-w-[85vw] h-full bg-brand-900 text-surface flex flex-col shadow-xl">
                            <div class="px-4 h-16 flex items-center justify-between border-b border-brand-800">
                                <span class="font-bold text-sm">Menu SIMPJ SMKN 4</span>
                                <button type="button" data-drawer-close aria-label="Tutup menu" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-brand-100 hover:bg-brand-800 cursor-pointer">
                                    <x-icon name="x" class="size-5" />
                                </button>
                            </div>
                            <div class="px-4 py-3 border-b border-brand-800 text-xs text-brand-200">
                                <div class="font-semibold text-surface">{{ $user->name }}</div>
                                <div>{{ $displayRoles }} &bull; {{ $semesterBadgeText }}</div>
                            </div>
                            <nav class="flex-1 overflow-y-auto p-3 space-y-1 text-sm">
                                <a href="{{ route('dashboard') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 {{ request()->routeIs('dashboard') ? 'bg-surface text-brand-900 font-semibold' : 'text-brand-100 hover:bg-brand-800' }}">
                                    <x-icon name="home" class="size-4.5" /><span>Dashboard</span>
                                </a>
                                @hasanyrole('guru|waka_kurikulum|kepsek')
                                    <a href="{{ route('journals.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 {{ request()->routeIs('journals.*') && !request()->routeIs('journals.validation') ? 'bg-surface text-brand-900 font-semibold' : 'text-brand-100 hover:bg-brand-800' }}">
                                        <x-icon name="book" class="size-4.5" /><span>Jurnal Pembelajaran</span>
                                    </a>
                                @endhasanyrole
                                @hasanyrole('waka_kurikulum|kepsek')
                                    <a href="{{ route('journals.validation') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 {{ request()->routeIs('journals.validation') ? 'bg-surface text-brand-900 font-semibold' : 'text-brand-100 hover:bg-brand-800' }}">
                                        <x-icon name="shield-check" class="size-4.5" /><span>Validasi Jurnal</span>
                                    </a>
                                    <a href="{{ route('monitoring.teachers') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 {{ request()->routeIs('monitoring.*') ? 'bg-surface text-brand-900 font-semibold' : 'text-brand-100 hover:bg-brand-800' }}">
                                        <x-icon name="chart" class="size-4.5" /><span>Kinerja Guru</span>
                                    </a>
                                @endhasanyrole
                                @hasanyrole('guru|waka_kurikulum|kepsek')
                                    <a href="{{ route('corrections.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 {{ request()->routeIs('corrections.*') ? 'bg-surface text-brand-900 font-semibold' : 'text-brand-100 hover:bg-brand-800' }}">
                                        <x-icon name="inbox" class="size-4.5" /><span>Permintaan Koreksi</span>
                                    </a>
                                @endhasanyrole
                                @hasanyrole('waka_kurikulum|kepsek|admin')
                                    <a href="{{ route('logs.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 {{ request()->routeIs('logs.*') ? 'bg-surface text-brand-900 font-semibold' : 'text-brand-100 hover:bg-brand-800' }}">
                                        <x-icon name="list" class="size-4.5" /><span>Log Audit &amp; Sah</span>
                                    </a>
                                @endhasanyrole
                                @role('admin')
                                    <div class="pt-3 pb-1 px-3 text-[11px] font-bold uppercase tracking-wider text-brand-200">Master Data &amp; Import</div>
                                    <a href="{{ route('admin.academic.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 text-brand-100 hover:bg-brand-800"><x-icon name="calendar" class="size-4.5" /><span>Akademik &amp; Libur</span></a>
                                    <a href="{{ route('admin.teachers.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 text-brand-100 hover:bg-brand-800"><x-icon name="users" class="size-4.5" /><span>Data Guru</span></a>
                                    <a href="{{ route('admin.class-groups.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 text-brand-100 hover:bg-brand-800"><x-icon name="db" class="size-4.5" /><span>Rombongan Belajar</span></a>
                                    <a href="{{ route('admin.subjects.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 text-brand-100 hover:bg-brand-800"><x-icon name="book" class="size-4.5" /><span>Mata Pelajaran</span></a>
                                    <a href="{{ route('admin.schedules.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 text-brand-100 hover:bg-brand-800"><x-icon name="clock" class="size-4.5" /><span>Jadwal Blok</span></a>
                                    <a href="{{ route('admin.users.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 text-brand-100 hover:bg-brand-800"><x-icon name="key" class="size-4.5" /><span>Akun &amp; Peran</span></a>
                                    <a href="{{ route('admin.imports.index') }}" class="min-h-11 flex items-center gap-3 rounded-[10px] px-3 py-2 text-brand-100 hover:bg-brand-800"><x-icon name="sheet" class="size-4.5" /><span>Import Excel</span></a>
                                @endrole
                            </nav>
                        </div>
                    </div>

                    <main id="main-content" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
                        <x-toast />
                        @yield('content')
                    </main>
                </div>
            </div>
        @else
            {{-- SHELL MOBILE-FIRST: KHUSUS GURU --}}
            <header class="bg-surface border-b border-n-200 sticky top-0 z-30">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-5 min-w-0">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                            <span class="inline-flex items-center justify-center size-9 rounded-[10px] bg-brand-700 text-surface text-sm font-bold shrink-0">S4</span>
                            <div class="leading-tight min-w-0">
                                <div class="text-sm font-bold text-n-900 truncate">SIMPJ SMKN 4</div>
                                <div class="text-[11px] text-n-500 truncate">{{ $semesterBadgeText }}</div>
                            </div>
                        </a>

                        <nav aria-label="Navigasi guru" class="hidden md:flex items-center gap-1 text-sm font-medium">
                            <a href="{{ route('dashboard') }}"
                                class="min-h-10 inline-flex items-center gap-2 px-3 py-2 rounded-[10px] {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-800 font-semibold' : 'text-n-600 hover:bg-n-100' }}">
                                <x-icon name="home" class="size-4" /><span>Beranda</span>
                            </a>
                            @hasanyrole('guru|waka_kurikulum|kepsek')
                                <a href="{{ route('journals.index') }}"
                                    class="min-h-10 inline-flex items-center gap-2 px-3 py-2 rounded-[10px] {{ request()->routeIs('journals.index', 'journals.edit', 'journals.show') ? 'bg-brand-50 text-brand-800 font-semibold' : 'text-n-600 hover:bg-n-100' }}">
                                    <x-icon name="book" class="size-4" /><span>Jurnal Saya</span>
                                </a>
                            @endhasanyrole
                            @role('guru')
                                <a href="{{ route('journals.create') }}"
                                    class="min-h-10 inline-flex items-center gap-2 px-3 py-2 rounded-[10px] {{ request()->routeIs('journals.create') ? 'bg-brand-700 text-surface font-semibold' : 'text-brand-700 hover:bg-brand-50 font-semibold' }}">
                                    <x-icon name="plus" class="size-4" /><span>Buat Jurnal</span>
                                </a>
                            @endrole
                            @hasanyrole('guru|waka_kurikulum|kepsek')
                                <a href="{{ route('corrections.index') }}"
                                    class="min-h-10 inline-flex items-center gap-2 px-3 py-2 rounded-[10px] {{ request()->routeIs('corrections.*') ? 'bg-brand-50 text-brand-800 font-semibold' : 'text-n-600 hover:bg-n-100' }}">
                                    <x-icon name="inbox" class="size-4" /><span>Koreksi</span>
                                </a>
                            @endhasanyrole
                        </nav>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <div class="text-right hidden sm:block leading-tight">
                            <div class="text-xs font-semibold text-n-900">{{ $user->name }}</div>
                            <div class="text-[11px] text-n-500">{{ $displayRoles }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="min-h-11 md:min-h-9 inline-flex items-center gap-1.5 rounded-[10px] border border-n-400 bg-surface px-3 py-1.5 text-xs font-semibold text-n-800 hover:bg-n-50 cursor-pointer">
                                <x-icon name="logout" class="size-3.5" />
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="main-content" class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-5 pb-24 md:pb-8">
                <x-toast />
                @yield('content')
            </main>

            {{-- Mobile Sticky Bottom Navigation (Guru) --}}
            <nav aria-label="Navigasi bawah guru" class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-surface border-t border-n-200 shadow-[0_-4px_12px_rgb(23_22_19/0.06)]">
                <div class="grid grid-cols-4 h-16">
                    <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold {{ request()->routeIs('dashboard') ? 'text-brand-700' : 'text-n-600' }}">
                        <x-icon name="home" class="size-5" />
                        <span>Beranda</span>
                    </a>
                    <a href="{{ route('journals.index') }}" class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold {{ request()->routeIs('journals.index', 'journals.edit', 'journals.show') ? 'text-brand-700' : 'text-n-600' }}">
                        <x-icon name="book" class="size-5" />
                        <span>Jurnal</span>
                    </a>
                    @role('guru')
                        <a href="{{ route('journals.create') }}" class="flex flex-col items-center justify-center gap-1 text-[11px] font-bold text-brand-700">
                            <span class="inline-flex items-center justify-center size-8 rounded-full bg-brand-700 text-surface shadow-xs">
                                <x-icon name="plus" class="size-4" />
                            </span>
                            <span>Isi Baru</span>
                        </a>
                    @endrole
                    <a href="{{ route('corrections.index') }}" class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold {{ request()->routeIs('corrections.*') ? 'text-brand-700' : 'text-n-600' }}">
                        <x-icon name="inbox" class="size-5" />
                        <span>Koreksi</span>
                    </a>
                </div>
            </nav>
        @endif
    @endauth

    {{-- Global Reusable Confirmation Modal (Sah, Validasi, Kembalikan, Setujui/Tolak, Soft-Delete) --}}
    <x-modal id="confirm-modal" title="Konfirmasi Pengesahan">
        <div class="flex items-start justify-between gap-3">
            <h3 id="confirm-modal-title" class="text-lg font-bold text-n-900">Konfirmasi Pengesahan</h3>
            <button type="button" onclick="closeConfirmModal()" aria-label="Tutup dialog"
                class="min-h-10 min-w-10 -mr-2 -mt-2 inline-flex items-center justify-center rounded-full text-n-500 hover:bg-n-100 hover:text-n-800 cursor-pointer">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <div id="confirm-modal-summary" class="hidden mt-3 rounded-[10px] bg-n-50 border border-n-200 px-3.5 py-2.5 text-xs font-medium text-n-800"></div>

        <p id="confirm-modal-message" class="mt-2.5 text-sm text-n-600 leading-relaxed"></p>

        <div id="confirm-modal-legal" class="hidden mt-3.5 rounded-[10px] border border-brand-200 bg-brand-50 p-3 text-xs text-brand-900 leading-relaxed flex items-start gap-2.5">
            <x-icon name="shield-check" class="size-4 text-brand-700 shrink-0 mt-0.5" />
            <div>
                <span class="font-semibold">Bukti Pengesahan Digital:</span>
                Tindakan ini dicatat permanen ke log audit beserta <strong>nama lengkap, peran, alamat IP, waktu server, dan hash SHA-256</strong> isi jurnal.
            </div>
        </div>

        <div id="confirm-modal-note-wrap" class="mt-4 hidden space-y-1.5">
            <label id="confirm-modal-note-label" for="confirm-modal-note" class="block text-xs font-semibold text-n-700">Catatan</label>
            <textarea id="confirm-modal-note" rows="3" class="w-full rounded-[10px] border border-n-400 bg-surface px-3.5 py-2.5 text-sm text-n-900 placeholder:text-n-500 focus:border-brand-600" placeholder="Masukkan catatan bila diperlukan..."></textarea>
            <p id="confirm-modal-note-error" role="alert" class="hidden text-xs font-medium text-danger-700"></p>
        </div>

        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
            <button type="button" onclick="closeConfirmModal()" class="min-h-11 px-4 py-2.5 text-sm font-semibold rounded-[10px] border border-n-400 bg-surface text-n-800 hover:bg-n-50 cursor-pointer">
                Batal
            </button>
            <button type="button" id="confirm-modal-submit" class="min-h-11 px-5 py-2.5 text-sm font-semibold rounded-[10px] border border-brand-700 bg-brand-700 text-surface hover:bg-brand-800 cursor-pointer">
                Ya, Sahkan
            </button>
        </div>
    </x-modal>
</body>
</html>
