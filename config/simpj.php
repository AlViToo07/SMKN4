<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Aturan Status Sesi Pembelajaran (Terpusat)
    |--------------------------------------------------------------------------
    | Seluruh perilaku status sesi jurnal (wajib alasan, wajib materi/uraian,
    | wajib tautan sesi kegiatan, dihitung sebagai target KPI, dan dihitung
    | sebagai hadir mengajar) dipusatkan di sini melalui App\Support\SessionStatus.
    */
    'session_statuses' => [
        'held' => [
            'label' => 'Terlaksana',
            'requires_reason' => false,
            'requires_topic_and_activity' => true,
            'requires_session_link' => false,
            'counts_as_target' => true,
            'counts_as_teaching' => true,
            'icon' => 'check-circle',
            'badge_class' => 'bg-surface border-[1.5px] border-n-400 text-n-800',
        ],
        'teacher_absent' => [
            'label' => 'Guru Berhalangan',
            'requires_reason' => true,
            'requires_topic_and_activity' => false,
            'requires_session_link' => false,
            'counts_as_target' => true,
            'counts_as_teaching' => false,
            'icon' => 'user-minus',
            'badge_class' => 'bg-surface border-[1.5px] border-danger-600 text-danger-800',
        ],
        'replaced' => [
            'label' => 'Digantikan',
            'requires_reason' => false,
            'requires_topic_and_activity' => true,
            'requires_session_link' => false,
            'counts_as_target' => true,
            'counts_as_teaching' => true,
            'icon' => 'swap',
            'badge_class' => 'bg-surface border-[1.5px] border-info-700 text-info-800',
        ],
        'class_activity' => [
            'label' => 'Kelas Mengikuti Kegiatan',
            'requires_reason' => false,
            'requires_topic_and_activity' => false,
            'requires_session_link' => true,
            'counts_as_target' => false,
            'counts_as_teaching' => false,
            'icon' => 'calendar',
            'badge_class' => 'bg-surface border-[1.5px] border-brand-600 text-brand-800',
        ],
    ],

    'absence_reasons' => [
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'dinas' => 'Dinas Luar',
        'tanpa_keterangan' => 'Tanpa Keterangan',
    ],

    'document_types' => [
        'teacher_journal' => 'Jurnal Pembelajaran',
        'cocurricular_journal' => 'Jurnal Kokurikuler',
    ],
];
