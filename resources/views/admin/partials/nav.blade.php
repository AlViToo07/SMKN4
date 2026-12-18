@php
    $adminNav = [
        ['label' => 'Akademik & Libur', 'route' => 'admin.academic.index', 'match' => 'admin.academic.*', 'icon' => 'calendar'],
        ['label' => 'Data Guru', 'route' => 'admin.teachers.index', 'match' => 'admin.teachers.*', 'icon' => 'users'],
        ['label' => 'Rombel', 'route' => 'admin.class-groups.index', 'match' => 'admin.class-groups.*', 'icon' => 'db'],
        ['label' => 'Mata Pelajaran', 'route' => 'admin.subjects.index', 'match' => 'admin.subjects.*', 'icon' => 'book'],
        ['label' => 'Jadwal Blok', 'route' => 'admin.schedules.index', 'match' => 'admin.schedules.*', 'icon' => 'clock'],
        ['label' => 'Kegiatan Kokurikuler', 'route' => 'admin.cocurricular-activities.index', 'match' => 'admin.cocurricular-activities.*', 'icon' => 'users'],
        ['label' => 'Akun & Peran', 'route' => 'admin.users.index', 'match' => 'admin.users.*', 'icon' => 'key'],
        ['label' => 'Import Excel', 'route' => 'admin.imports.index', 'match' => 'admin.imports.*', 'icon' => 'sheet'],
        ['label' => 'Background Login', 'route' => 'admin.login-backgrounds.index', 'match' => 'admin.login-backgrounds.*', 'icon' => 'image'],
    ];
@endphp

<nav aria-label="Navigasi Master Data Admin" class="mb-5 flex flex-wrap items-center gap-2">
    @foreach ($adminNav as $item)
        @php($active = request()->routeIs($item['match']))
        <a href="{{ route($item['route']) }}"
            @if($active) aria-current="page" @endif
            class="btn-interactive min-h-11 inline-flex items-center gap-2 rounded-[var(--radius-control)] border px-4 py-2 text-sm font-semibold whitespace-nowrap shrink-0 {{ $active ? 'bg-brand-700 border-brand-700 text-white shadow-[var(--shadow-card)]' : 'bg-surface border-n-200 text-n-800 hover:bg-n-50 hover:border-n-400' }}">
            <x-icon :name="$item['icon']" class="size-4" />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
