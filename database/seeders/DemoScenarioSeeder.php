<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\CocurricularActivity;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RoleSyncService;
use App\Services\ScheduleConflictService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoScenarioSeeder extends Seeder
{
    /**
     * Isi data master dummy lengkap untuk skenario penggunaan Admin, Guru, Waka Kurikulum, & Kepsek.
     * Bersifat idempoten (aman dijalankan ulang tanpa duplikasi).
     */
    public function run(): void
    {
        if (! User::query()->where('email', 'admin@smkn4.sch.id')->exists()) {
            $this->call(SimpjSeeder::class);
        }

        $roleSync = app(RoleSyncService::class);
        $conflictService = app(ScheduleConflictService::class);
        $roleSync->ensureRolesExist();

        // 1. Tahun Ajaran & Semester (termasuk 1 tahun ajaran arsip)
        $prevYear = AcademicYear::query()->firstOrCreate(
            ['name' => '2025/2026'],
            [
                'starts_on' => '2025-07-14',
                'ends_on' => '2026-06-19',
                'is_current' => false,
            ]
        );
        Semester::query()->firstOrCreate(
            ['academic_year_id' => $prevYear->id, 'name' => 'Genap'],
            [
                'starts_on' => '2026-01-05',
                'ends_on' => '2026-06-19',
                'is_current' => false,
            ]
        );

        $year = AcademicYear::query()->where('is_current', true)->first()
            ?? AcademicYear::query()->where('name', '2026/2027')->firstOrFail();

        $semester = Semester::query()->where('is_current', true)->first()
            ?? Semester::query()->where('academic_year_id', $year->id)->where('name', 'Ganjil')->firstOrFail();

        // 2. Jurusan / Program Keahlian SMKN 4
        $programs = [
            'TM' => Program::query()->firstOrCreate(['code' => 'TM'], ['name' => 'Teknik Mesin', 'active' => true]),
            'TG' => Program::query()->firstOrCreate(['code' => 'TG'], ['name' => 'Teknik Grafika', 'active' => true]),
            'AN' => Program::query()->firstOrCreate(['code' => 'AN'], ['name' => 'Animasi', 'active' => true]),
            'RPL' => Program::query()->firstOrCreate(['code' => 'RPL'], ['name' => 'Rekayasa Perangkat Lunak', 'active' => true]),
            'TKJ' => Program::query()->firstOrCreate(['code' => 'TKJ'], ['name' => 'Teknik Komputer dan Jaringan', 'active' => true]),
            'DKV' => Program::query()->firstOrCreate(['code' => 'DKV'], ['name' => 'Desain Komunikasi Visual', 'active' => true]),
        ];

        // 3. Data Guru & Akun Login (semua akun menggunakan password default: "password")
        $teacherDefs = [
            'budi' => [
                'employee_no' => '198501012010011001',
                'name' => 'Budi Santoso, S.Pd',
                'email' => 'budi@smkn4.sch.id',
                'phone' => '081234567890',
                'active' => true,
                'has_user' => true,
            ],
            'siti' => [
                'employee_no' => '198904122014022003',
                'name' => 'Siti Aminah, S.Kom',
                'email' => 'siti@smkn4.sch.id',
                'phone' => '081298765432',
                'active' => true,
                'has_user' => true,
            ],
            'fauzi' => [
                'employee_no' => '198305142009021004',
                'name' => 'Ahmad Fauzi, S.Pd',
                'email' => 'fauzi@smkn4.sch.id',
                'phone' => '081311223344',
                'active' => true,
                'has_user' => true,
            ],
            'dewi' => [
                'employee_no' => '198708212011012007',
                'name' => 'Dewi Lestari, M.Pd',
                'email' => 'dewi@smkn4.sch.id',
                'phone' => '081322334455',
                'active' => true,
                'has_user' => true,
            ],
            'hendra' => [
                'employee_no' => '198411032010011009',
                'name' => 'Hendra Wijaya, S.T',
                'email' => 'hendra@smkn4.sch.id',
                'phone' => '081333445566',
                'active' => true,
                'has_user' => true,
            ],
            'rina' => [
                'employee_no' => '199002152015032005',
                'name' => 'Rina Kartika, S.Sn',
                'email' => 'rina@smkn4.sch.id',
                'phone' => '081344556677',
                'active' => true,
                'has_user' => true,
            ],
            'dedi' => [
                'employee_no' => '199106182019031006',
                'name' => 'Dedi Kurniawan, S.Kom',
                'email' => 'dedi@smkn4.sch.id',
                'phone' => '081355667788',
                'active' => true,
                'has_user' => true,
            ],
            'nurul' => [
                'employee_no' => '199209252019032008',
                'name' => 'Nurul Hidayah, S.Pd',
                'email' => 'nurul@smkn4.sch.id',
                'phone' => '081366778899',
                'active' => true,
                'has_user' => true,
            ],
            'eko' => [
                'employee_no' => '198812102014021002',
                'name' => 'Eko Prasetyo, S.Kom',
                'email' => 'eko@smkn4.sch.id',
                'phone' => '081377889900',
                'active' => true,
                'has_user' => true,
            ],
            'yuli' => [
                'employee_no' => '199303072020122011',
                'name' => 'Yuli Astuti, S.Pd',
                'email' => 'yuli@smkn4.sch.id',
                'phone' => '081388990011',
                'active' => true,
                'has_user' => true,
            ],
            // Skenario guru & akun nonaktif (uji blokir login akun nonaktif)
            'agus_nonaktif' => [
                'employee_no' => '197804202006041003',
                'name' => 'Agus Salim, S.T',
                'email' => 'agus@smkn4.sch.id',
                'phone' => '081399001122',
                'active' => false,
                'has_user' => true,
            ],
            // Skenario master data guru sebelum dibuatkan akun login
            'rizky_belum_akun' => [
                'employee_no' => '199501112023211004',
                'name' => 'Rizky Ramadhan, S.Pd',
                'email' => 'rizky.master@smkn4.sch.id',
                'phone' => '081310203040',
                'active' => true,
                'has_user' => false,
            ],
        ];

        $teachers = [];
        foreach ($teacherDefs as $key => $def) {
            $user = null;
            if ($def['has_user']) {
                $user = User::query()->firstOrCreate(
                    ['email' => $def['email']],
                    [
                        'name' => $def['name'],
                        'password' => Hash::make('password'),
                        'is_active' => $def['active'],
                    ]
                );
            }

            $teachers[$key] = Teacher::query()->firstOrCreate(
                ['employee_no' => $def['employee_no']],
                [
                    'user_id' => $user?->id,
                    'name' => $def['name'],
                    'email' => $def['email'],
                    'phone' => $def['phone'],
                    'active' => $def['active'],
                ]
            );
        }

        // 4. Data Rombongan Belajar (lintas jurusan & tingkat X–XII, termasuk yang belum ada guru wali & 1 arsip nonaktif)
        $rombelDefs = [
            'X TM 1' => [$year->id, $programs['TM']->id, 10, $teachers['budi']->id, true],
            'X RPL 1' => [$year->id, $programs['RPL']->id, 10, $teachers['siti']->id, true],
            'X TG 1' => [$year->id, $programs['TG']->id, 10, $teachers['dewi']->id, true],
            'X AN 1' => [$year->id, $programs['AN']->id, 10, $teachers['rina']->id, true],
            'X TKJ 1' => [$year->id, $programs['TKJ']->id, 10, $teachers['eko']->id, true],
            'X DKV 1' => [$year->id, $programs['DKV']->id, 10, null, true], // skenario belum ada guru wali
            'XI TM 1' => [$year->id, $programs['TM']->id, 11, $teachers['fauzi']->id, true],
            'XI RPL 1' => [$year->id, $programs['RPL']->id, 11, $teachers['dedi']->id, true],
            'XI TG 1' => [$year->id, $programs['TG']->id, 11, $teachers['nurul']->id, true],
            'XI AN 1' => [$year->id, $programs['AN']->id, 11, null, true], // skenario belum ada guru wali
            'XII TM 1' => [$year->id, $programs['TM']->id, 12, $teachers['hendra']->id, true],
            'XII RPL 1' => [$year->id, $programs['RPL']->id, 12, null, true],
            'XII TG Arsip' => [$prevYear->id, $programs['TG']->id, 12, null, false], // skenario arsip nonaktif
        ];

        $rombels = [];
        foreach ($rombelDefs as $name => [$yearId, $programId, $grade, $homeroomId, $active]) {
            $cg = ClassGroup::query()->firstOrCreate(
                ['academic_year_id' => $yearId, 'name' => $name],
                [
                    'program_id' => $programId,
                    'homeroom_teacher_id' => $homeroomId,
                    'grade' => $grade,
                    'active' => $active,
                ]
            );
            if ($homeroomId !== null && $cg->homeroom_teacher_id === null) {
                $cg->update(['homeroom_teacher_id' => $homeroomId]);
            }
            $rombels[$name] = $cg;
        }

        // 5. Data Mata Pelajaran (Umum, Kejuruan, Pilihan, Mulok, Pembinaan/Perwalian)
        $subjectDefs = [
            // Umum
            ['Matematika', null, 10, 'umum'],
            ['Matematika', null, 11, 'umum'],
            ['Matematika', null, 12, 'umum'],
            ['Bahasa Indonesia', null, 10, 'umum'],
            ['Bahasa Indonesia', null, 11, 'umum'],
            ['Bahasa Indonesia', null, 12, 'umum'],
            ['Bahasa Inggris', null, 10, 'umum'],
            ['Bahasa Inggris', null, 11, 'umum'],
            ['Pendidikan Pancasila', null, 10, 'umum'],
            ['Sejarah', null, 11, 'umum'],
            ['Pendidikan Agama & Budi Pekerti', null, 10, 'umum'],
            ['Projek Kreatif & Kewirausahaan', null, 12, 'umum'],
            // Kejuruan per program keahlian
            ['Gambar Teknik Mesin', $programs['TM']->id, 10, 'kejuruan'],
            ['Teknik Pemesinan Bubut', $programs['TM']->id, 11, 'kejuruan'],
            ['Teknik Pemesinan CNC', $programs['TM']->id, 12, 'kejuruan'],
            ['Desain Grafis Percetakan', $programs['TG']->id, 10, 'kejuruan'],
            ['Teknik Cetak Offset', $programs['TG']->id, 11, 'kejuruan'],
            ['Dasar-Dasar Animasi 2D', $programs['AN']->id, 10, 'kejuruan'],
            ['Pemodelan 3D Karakter', $programs['AN']->id, 11, 'kejuruan'],
            ['Dasar Pemrograman', $programs['RPL']->id, 10, 'kejuruan'],
            ['Pemrograman Web & Perangkat Bergerak', $programs['RPL']->id, 11, 'kejuruan'],
            ['Basis Data Lanjut', $programs['RPL']->id, 12, 'kejuruan'],
            ['Dasar Teknik Jaringan Komputer', $programs['TKJ']->id, 10, 'kejuruan'],
            ['Prinsip Dasar Desain Komunikasi Visual', $programs['DKV']->id, 10, 'kejuruan'],
            // Mulok & Pilihan
            ['Bahasa Jawa', null, 10, 'mulok'],
            ['Bahasa Jepang', null, 11, 'pilihan'],
            // Pembinaan (Perwalian)
            ['Perwalian', null, 10, 'pembinaan'],
            ['Perwalian', null, 11, 'pembinaan'],
            ['Perwalian', null, 12, 'pembinaan'],
        ];

        $subjects = [];
        foreach ($subjectDefs as [$sName, $pId, $grade, $groupType]) {
            $sub = Subject::query()->firstOrCreate(
                ['name' => $sName, 'program_id' => $pId, 'grade' => $grade],
                ['group_type' => $groupType, 'active' => true]
            );
            $subjects["{$sName}|{$grade}"] = $sub;
        }

        // 6. Hari Non-Efektif Semester Ganjil 2026/2027 (tidak memblokir hari kerja biasa)
        $holidays = [
            ['2026-08-17', 'libur', 'Hari Kemerdekaan RI'],
            ['2026-10-12', 'ujian', 'Penilaian Tengah Semester (PTS) Ganjil'],
            ['2026-12-07', 'ujian', 'Asesmen Sumatif Akhir Semester (ASAS)'],
            ['2026-12-18', 'kegiatan', 'Class Meeting & Gelar Karya Akhir Semester'],
            ['2026-12-25', 'libur', 'Hari Raya Natal'],
        ];
        foreach ($holidays as [$hDate, $hType, $hNote]) {
            $existingHoliday = Holiday::query()
                ->where('semester_id', $semester->id)
                ->whereDate('date', $hDate)
                ->first();

            if (! $existingHoliday) {
                Holiday::query()->create([
                    'semester_id' => $semester->id,
                    'date' => $hDate,
                    'type' => $hType,
                    'note' => $hNote,
                ]);
            }
        }

        // 7. Master Kegiatan Kokurikuler (dikelola Admin, dipilih Guru pada formulir kokurikuler)
        $cocurActivities = [
            ['Outing Class Industri', 'luar_sekolah', 'Industri / Dunia Kerja Mitra', 'Kunjungan pembelajaran langsung ke dunia usaha dan dunia industri.'],
            ['Gelar Karya & Proyek Kokurikuler', 'dalam_sekolah', 'Aula / Lapangan SMKN 4', 'Pameran dan presentasi proyek pembelajaran kokurikuler siswa.'],
            ['Kunjungan Studi Lapangan', 'luar_sekolah', 'Lokasi Studi Eksternal', 'Kegiatan pembelajaran kontekstual di luar lingkungan sekolah.'],
            ['Projek Penguatan Profil Pelajar Pancasila (P5)', 'dalam_sekolah', 'Area Kampus SMKN 4', 'Pendampingan tema kearifan lokal, kewirausahaan, dan kebekerjaan.'],
            ['Bakti Sosial & Peduli Lingkungan', 'luar_sekolah', 'Lingkungan Sekitar Sekolah', 'Kegiatan pengabdian masyarakat bersama guru wali kelas & pendamping.'],
        ];
        foreach ($cocurActivities as [$cName, $cMode, $cLoc, $cDesc]) {
            CocurricularActivity::query()->firstOrCreate(
                ['name' => $cName],
                ['mode' => $cMode, 'default_location' => $cLoc, 'description' => $cDesc, 'active' => true]
            );
        }

        // 8. Jadwal Blok Senin–Jumat (bebas bentrok, mencakup reguler, tanpa guru, & perwalian 2-mingguan)
        $createBlock = function (array $attrs) use ($conflictService, $semester): Schedule {
            $key = [
                'semester_id' => $semester->id,
                'class_group_id' => $attrs['class_group_id'],
                'day_of_week' => $attrs['day_of_week'],
                'period_start' => $attrs['period_start'],
                'period_end' => $attrs['period_end'],
                'kind' => $attrs['kind'] ?? Schedule::KIND_PELAJARAN,
            ];

            $existing = Schedule::query()->where($key)->first();
            if ($existing) {
                return $existing;
            }

            $payload = array_merge($key, [
                'subject_id' => $attrs['subject_id'],
                'teacher_id' => $attrs['teacher_id'],
                'recurrence_weeks' => $attrs['recurrence_weeks'] ?? 1,
                'anchor_date' => $attrs['anchor_date'] ?? null,
                'replaces_schedule_id' => $attrs['replaces_schedule_id'] ?? null,
                'starts_at' => $attrs['starts_at'],
                'ends_at' => $attrs['ends_at'],
                'room' => $attrs['room'],
                'active' => true,
            ]);

            $conflictService->validateOrFail($payload);

            return Schedule::query()->create($payload);
        };

        // Jadwal Blok Jam ke-1–3 (07:00–09:15)
        // Catatan: X TM 1 (Mon-Fri P1-3 Budi) & X RPL 1 (Mon-Thu P1-3 Siti, Fri null) sudah dari SimpjSeeder
        $slot1to3 = [
            // Senin (1)
            ['X TG 1', 1, 'Bahasa Indonesia|10', 'dewi', 'Ruang 101'],
            ['X AN 1', 1, 'Dasar-Dasar Animasi 2D|10', 'rina', 'Lab Animasi 1'],
            ['X TKJ 1', 1, 'Dasar Teknik Jaringan Komputer|10', 'eko', 'Lab Jaringan 1'],
            ['XI TM 1', 1, 'Matematika|11', 'fauzi', 'Ruang 201'],
            ['XI RPL 1', 1, 'Pemrograman Web & Perangkat Bergerak|11', 'dedi', 'Lab RPL 2'],
            ['XI TG 1', 1, 'Bahasa Inggris|11', 'nurul', 'Ruang 203'],
            ['XII TM 1', 1, 'Teknik Pemesinan CNC|12', 'hendra', 'Bengkel CNC'],
            ['XII RPL 1', 1, 'Projek Kreatif & Kewirausahaan|12', 'yuli', 'Ruang 302'],

            // Selasa (2)
            ['X TG 1', 2, 'Bahasa Inggris|10', 'nurul', 'Ruang 101'],
            ['X AN 1', 2, 'Bahasa Indonesia|10', 'dewi', 'Ruang 102'],
            ['X TKJ 1', 2, 'Matematika|10', 'fauzi', 'Ruang 103'],
            ['XI TM 1', 2, 'Teknik Pemesinan Bubut|11', 'hendra', 'Bengkel TM 2'],
            ['XI RPL 1', 2, 'Pemrograman Web & Perangkat Bergerak|11', 'dedi', 'Lab RPL 2'],
            ['XI TG 1', 2, 'Sejarah|11', 'yuli', 'Ruang 203'],
            ['XI AN 1', 2, 'Pemodelan 3D Karakter|11', 'rina', 'Lab Animasi 2'],
            ['X DKV 1', 2, 'Pendidikan Agama & Budi Pekerti|10', 'eko', 'Ruang 106'],

            // Rabu (3)
            ['X TG 1', 3, 'Desain Grafis Percetakan|10', 'dewi', 'Lab Grafika 1'],
            ['X AN 1', 3, 'Dasar-Dasar Animasi 2D|10', 'rina', 'Lab Animasi 1'],
            ['X TKJ 1', 3, 'Dasar Teknik Jaringan Komputer|10', 'eko', 'Lab Jaringan 1'],
            ['XI TM 1', 3, 'Teknik Pemesinan Bubut|11', 'hendra', 'Bengkel TM 2'],
            ['XI RPL 1', 3, 'Pemrograman Web & Perangkat Bergerak|11', 'dedi', 'Lab RPL 2'],
            ['XI TG 1', 3, 'Sejarah|11', 'yuli', 'Ruang 203'],
            // Skenario Jadwal Tanpa Guru (Admin dapat menetapkan guru, Waka melihat di KPI)
            ['XI AN 1', 3, 'Pemodelan 3D Karakter|11', null, 'Lab Animasi 2'],
            ['X DKV 1', 3, 'Matematika|10', 'fauzi', 'Ruang 106'],

            // Kamis (4)
            ['X TG 1', 4, 'Pendidikan Pancasila|10', 'yuli', 'Ruang 101'],
            ['X AN 1', 4, 'Matematika|10', 'fauzi', 'Ruang 102'],
            ['X TKJ 1', 4, 'Bahasa Inggris|10', 'nurul', 'Ruang 103'],
            ['XI TM 1', 4, 'Teknik Pemesinan Bubut|11', 'hendra', 'Bengkel TM 2'],
            ['XI RPL 1', 4, 'Pemrograman Web & Perangkat Bergerak|11', 'dedi', 'Lab RPL 2'],
            ['XI TG 1', 4, 'Bahasa Indonesia|11', 'dewi', 'Ruang 203'],
            ['XI AN 1', 4, 'Pemodelan 3D Karakter|11', 'rina', 'Lab Animasi 2'],
            ['XII RPL 1', 4, 'Basis Data Lanjut|12', 'eko', 'Lab RPL 3'],

            // Jumat (5)
            ['X TG 1', 5, 'Matematika|10', 'fauzi', 'Ruang 101'],
            ['X AN 1', 5, 'Pendidikan Pancasila|10', 'yuli', 'Ruang 102'],
            ['X TKJ 1', 5, 'Dasar Teknik Jaringan Komputer|10', 'eko', 'Lab Jaringan 1'],
            ['XI TM 1', 5, 'Teknik Pemesinan Bubut|11', 'hendra', 'Bengkel TM 2'],
            ['XI TG 1', 5, 'Bahasa Inggris|11', 'nurul', 'Ruang 203'],
            ['XII TM 1', 5, 'Bahasa Indonesia|12', 'dewi', 'Ruang 301'],
            ['XII RPL 1', 5, 'Basis Data Lanjut|12', 'siti', 'Lab RPL 2'],
        ];

        foreach ($slot1to3 as [$cgName, $day, $subKey, $tKey, $room]) {
            $createBlock([
                'class_group_id' => $rombels[$cgName]->id,
                'subject_id' => $subjects[$subKey]->id,
                'teacher_id' => $tKey ? $teachers[$tKey]->id : null,
                'day_of_week' => $day,
                'period_start' => 1,
                'period_end' => 3,
                'starts_at' => '07:00:00',
                'ends_at' => '09:15:00',
                'room' => $room,
            ]);
        }

        // Jadwal Blok Jam ke-4–5 (09:30–11:00)
        $slot4to5 = [
            ['X TM 1', 1, 'Pendidikan Pancasila|10', 'yuli', 'Ruang 104'],
            ['X RPL 1', 1, 'Matematika|10', 'fauzi', 'Ruang 105'],
            ['X TG 1', 1, 'Bahasa Inggris|10', 'nurul', 'Ruang 101'],
            ['XI TM 1', 1, 'Teknik Pemesinan Bubut|11', 'hendra', 'Bengkel TM 2'],
            ['XII RPL 1', 1, 'Basis Data Lanjut|12', 'dedi', 'Lab RPL 2'],

            ['X TM 1', 2, 'Bahasa Indonesia|10', 'dewi', 'Ruang 104'],
            ['X RPL 1', 2, 'Pendidikan Pancasila|10', 'yuli', 'Ruang 105'],
            ['X TKJ 1', 2, 'Dasar Teknik Jaringan Komputer|10', 'eko', 'Lab Jaringan 1'],
            ['XI TG 1', 2, 'Matematika|11', 'fauzi', 'Ruang 203'],

            ['X TM 1', 3, 'Bahasa Inggris|10', 'nurul', 'Ruang 104'],
            ['X RPL 1', 3, 'Matematika|10', 'fauzi', 'Ruang 105'],
            ['XI TM 1', 3, 'Sejarah|11', 'yuli', 'Ruang 201'],
            ['X DKV 1', 3, 'Prinsip Dasar Desain Komunikasi Visual|10', 'rina', 'Lab DKV 1'],

            ['X TG 1', 4, 'Bahasa Jawa|10', 'dewi', 'Ruang 101'],
            ['XI RPL 1', 4, 'Bahasa Jepang|11', 'nurul', 'Ruang 202'],
            ['XII TM 1', 4, 'Teknik Pemesinan CNC|12', 'budi', 'Bengkel CNC'],
        ];

        foreach ($slot4to5 as [$cgName, $day, $subKey, $tKey, $room]) {
            $createBlock([
                'class_group_id' => $rombels[$cgName]->id,
                'subject_id' => $subjects[$subKey]->id,
                'teacher_id' => $tKey ? $teachers[$tKey]->id : null,
                'day_of_week' => $day,
                'period_start' => 4,
                'period_end' => 5,
                'starts_at' => '09:30:00',
                'ends_at' => '11:00:00',
                'room' => $room,
            ]);
        }

        // Skenario Perwalian 2-Mingguan (Bagian A: menggantikan mapel di XI RPL 1 Rabu P4-5)
        $replacedLesson = $createBlock([
            'class_group_id' => $rombels['XI RPL 1']->id,
            'subject_id' => $subjects['Pemrograman Web & Perangkat Bergerak|11']->id,
            'teacher_id' => $teachers['siti']->id,
            'day_of_week' => 3,
            'period_start' => 4,
            'period_end' => 5,
            'starts_at' => '09:30:00',
            'ends_at' => '11:00:00',
            'room' => 'Lab RPL 2',
        ]);

        $createBlock([
            'class_group_id' => $rombels['XI RPL 1']->id,
            'subject_id' => $subjects['Perwalian|11']->id,
            'teacher_id' => $teachers['dedi']->id, // Guru Wali XI RPL 1
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-13',
            'replaces_schedule_id' => $replacedLesson->id,
            'day_of_week' => 3,
            'period_start' => 4,
            'period_end' => 5,
            'starts_at' => '09:30:00',
            'ends_at' => '11:00:00',
            'room' => 'Lab RPL 2',
        ]);

        // Skenario Perwalian 2-Mingguan (Bagian B: slot khusus mandiri di X TG 1 Rabu P6-7)
        $createBlock([
            'class_group_id' => $rombels['X TG 1']->id,
            'subject_id' => $subjects['Perwalian|10']->id,
            'teacher_id' => $teachers['dewi']->id, // Guru Wali X TG 1
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-13',
            'day_of_week' => 3,
            'period_start' => 6,
            'period_end' => 7,
            'starts_at' => '11:15:00',
            'ends_at' => '12:45:00',
            'room' => 'Ruang X TG 1',
        ]);

        // Slot reguler P6-7 tambahan hari Rabu agar jadwal padat realistis
        $createBlock([
            'class_group_id' => $rombels['X AN 1']->id,
            'subject_id' => $subjects['Bahasa Inggris|10']->id,
            'teacher_id' => $teachers['nurul']->id,
            'day_of_week' => 3,
            'period_start' => 6,
            'period_end' => 7,
            'starts_at' => '11:15:00',
            'ends_at' => '12:45:00',
            'room' => 'Ruang 102',
        ]);
        $createBlock([
            'class_group_id' => $rombels['X TKJ 1']->id,
            'subject_id' => $subjects['Pendidikan Pancasila|10']->id,
            'teacher_id' => $teachers['yuli']->id,
            'day_of_week' => 3,
            'period_start' => 6,
            'period_end' => 7,
            'starts_at' => '11:15:00',
            'ends_at' => '12:45:00',
            'room' => 'Ruang 103',
        ]);
        $createBlock([
            'class_group_id' => $rombels['XII TM 1']->id,
            'subject_id' => $subjects['Matematika|12']->id,
            'teacher_id' => $teachers['fauzi']->id,
            'day_of_week' => 3,
            'period_start' => 6,
            'period_end' => 7,
            'starts_at' => '11:15:00',
            'ends_at' => '12:45:00',
            'room' => 'Ruang 301',
        ]);

        // 9. Sinkronkan peran otomatis guru pada seluruh akun aktif
        foreach (Teacher::query()->whereNotNull('user_id')->with('user')->get() as $teacher) {
            if ($teacher->user) {
                $roleSync->syncUserAutoRoles($teacher->user);
            }
        }
    }
}
