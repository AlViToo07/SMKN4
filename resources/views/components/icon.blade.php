@props([
    'name',
    'class' => 'size-5 shrink-0',
])

@php
    $icons = [
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/>',
        'check-double' => '<path d="M3 13l4 4L15 7"/><path d="M9 17l2 2 10-12"/>',
        'pencil' => '<path d="M4 20l1-4L16.5 4.5a2 2 0 013 3L8 19z"/><path d="M14.5 6.5l3 3"/>',
        'doc-check' => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M9.5 15l2 2 3.5-4"/>',
        'shield-check' => '<path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6z"/><path d="M9 12l2 2 4-4"/>',
        'uturn' => '<path d="M4 9h11a5 5 0 010 10H9"/><path d="M8 5L4 9l4 4"/>',
        'swap' => '<path d="M7 7h12l-3-3"/><path d="M17 17H5l3 3"/>',
        'user-minus' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.5 3-6 6-6s6 2.5 6 6"/><path d="M17 9h5"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>',
        'home' => '<path d="M4 11l8-7 8 7"/><path d="M6 10v10h12V10"/>',
        'book' => '<path d="M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2z"/><path d="M4 21V5"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
        'inbox' => '<path d="M4 13l2-8h12l2 8v6H4z"/><path d="M4 13h5l1 2h4l1-2h5"/>',
        'list' => '<path d="M5 6h14M5 12h14M5 18h9"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/>',
        'users' => '<circle cx="9" cy="9" r="3.5"/><path d="M3 20c0-3.5 3-6 6-6s6 2.5 6 6"/><circle cx="17" cy="8" r="2.5"/><path d="M17 13c2.5 0 4.5 2 4.5 5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'download' => '<path d="M12 4v11m0 0l-4-4m4 4l4-4M5 20h14"/>',
        'upload' => '<path d="M12 16V5m0 0l-4 4m4-4l4 4M5 20h14"/>',
        'warn' => '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17.5v.01"/>',
        'x-circle' => '<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'chev-down' => '<path d="M6 9l6 6 6-6"/>',
        'chev-right' => '<path d="M9 6l6 6-6 6"/>',
        'chev-left' => '<path d="M15 6l-6 6 6 6"/>',
        'chevrons-left' => '<path d="M11 7l-5 5 5 5"/><path d="M18 7l-5 5 5 5"/>',
        'panel-left' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/>',
        'text-size' => '<path d="M4 7V5h10v2M9 5v14M6 19h6"/><path d="M15 11h6M18 11v8"/>',
        'search' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4-4"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/>',
        'sort' => '<path d="M8 4v16m0 0l-3-3m3 3l3-3M16 20V4m0 0l-3 3m3-3l3 3"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'logout' => '<path d="M10 4H6a2 2 0 00-2 2v12a2 2 0 002 2h4M15 8l4 4-4 4M19 12H9"/>',
        'db' => '<ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v6c0 1.7 3 3 7 3s7-1.3 7-3V6M5 12v6c0 1.7 3 3 7 3s7-1.3 7-3v-6"/>',
        'sheet' => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M9.5 13h6M9.5 17h6"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3"/>',
        'filter' => '<path d="M4 5h16l-6 8v6l-4-2v-4z"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
        'trash' => '<path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/>',
        'undo' => '<path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 010 12h-3"/>',
        'cloud-off' => '<path d="M3 3l18 18M7 7.5A6 6 0 006 19h11M10 5a6 6 0 019 5 4 4 0 011 6.5"/>',
        'save' => '<path d="M5 4h11l3 3v13H5z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/>',
        'eye' => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.5"/>',
        'eye-off' => '<path d="M3 3l18 18"/><path d="M10.6 10.6a2.5 2.5 0 003.4 3.4"/><path d="M6.7 6.7C4.2 8.2 2 12 2 12s3.5 6 10 6c2 0 3.7-.5 5.2-1.3"/><path d="M9.9 4.2A10.7 10.7 0 0112 4c6.5 0 10 8 10 8a17.6 17.6 0 01-3.2 4.3"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
    ];
    $svgBody = $icons[$name] ?? $icons['info'];
@endphp

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    {!! $svgBody !!}
</svg>
