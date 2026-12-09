<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RoleSyncService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SimpjSeeder extends Seeder
{
    public function run(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@smkn4.sch.id'],
            [
                'name' => 'Administrator SIMPJ',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $admin->assignRole(RoleSyncService::ROLE_ADMIN);

        $waka = User::query()->firstOrCreate(
            ['email' => 'waka@smkn4.sch.id'],
            [
                'name' => 'Waka Kurikulum',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $waka->assignRole(RoleSyncService::ROLE_WAKA_KEPSEK);

        $budiUser = User::query()->firstOrCreate(
            ['email' => 'budi@smkn4.sch.id'],
            [
                'name' => 'Budi Santoso, S.Pd',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $sitiUser = User::query()->firstOrCreate(
            ['email' => 'siti@smkn4.sch.id'],
            [
                'name' => 'Siti Aminah, S.Kom',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $budiTeacher = Teacher::query()->firstOrCreate(
            ['employee_no' => '198501012010011001'],
            [
                'user_id' => $budiUser->id,
                'name' => 'Budi Santoso, S.Pd',
                'email' => 'budi@smkn4.sch.id',
                'phone' => '081234567890',
                'active' => true,
            ]
        );

        $sitiTeacher = Teacher::query()->firstOrCreate(
            ['employee_no' => '198904122014022003'],
            [
                'user_id' => $sitiUser->id,
                'name' => 'Siti Aminah, S.Kom',
                'email' => 'siti@smkn4.sch.id',
                'phone' => '081298765432',
                'active' => true,
            ]
        );

        $year = AcademicYear::query()->firstOrCreate(
            ['name' => '2026/2027'],
            [
                'starts_on' => '2026-07-13',
                'ends_on' => '2027-06-25',
                'is_current' => true,
            ]
        );

        $ganjil = Semester::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'Ganjil'],
            [
                'starts_on' => '2026-07-13',
                'ends_on' => '2026-12-23',
                'is_current' => true,
            ]
        );

        Semester::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'Genap'],
            [
                'starts_on' => '2027-01-04',
                'ends_on' => '2027-06-25',
                'is_current' => false,
            ]
        );

        $tm = Program::query()->firstOrCreate(['code' => 'TM'], ['name' => 'Teknik Mesin', 'active' => true]);
        $tg = Program::query()->firstOrCreate(['code' => 'TG'], ['name' => 'Teknik Grafika', 'active' => true]);
        $an = Program::query()->firstOrCreate(['code' => 'AN'], ['name' => 'Animasi', 'active' => true]);
        $rpl = Program::query()->firstOrCreate(['code' => 'RPL'], ['name' => 'Rekayasa Perangkat Lunak', 'active' => true]);

        $xtm1 = ClassGroup::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'X TM 1'],
            [
                'program_id' => $tm->id,
                'homeroom_teacher_id' => $budiTeacher->id,
                'grade' => 10,
                'active' => true,
            ]
        );

        $xrpl1 = ClassGroup::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'X RPL 1'],
            [
                'program_id' => $rpl->id,
                'homeroom_teacher_id' => null,
                'grade' => 10,
                'active' => true,
            ]
        );

        foreach ([
            ['20260001', 'Ahmad Fauzi', $xtm1->id],
            ['20260002', 'Bagas Pratama', $xtm1->id],
            ['20260003', 'Citra Lestari', $xtm1->id],
            ['20260004', 'Dina Permata', $xrpl1->id],
            ['20260005', 'Eko Saputra', $xrpl1->id],
        ] as [$no, $name, $cgId]) {
            Student::query()->firstOrCreate(
                ['student_no' => $no],
                ['class_group_id' => $cgId, 'name' => $name, 'active' => true]
            );
        }

        $matematika = Subject::query()->firstOrCreate(
            ['name' => 'Matematika', 'program_id' => null, 'grade' => 10],
            ['group_type' => 'umum', 'active' => true]
        );
        $gambarTeknik = Subject::query()->firstOrCreate(
            ['name' => 'Gambar Teknik Mesin', 'program_id' => $tm->id, 'grade' => 10],
            ['group_type' => 'kejuruan', 'active' => true]
        );
        $pemrograman = Subject::query()->firstOrCreate(
            ['name' => 'Dasar Pemrograman', 'program_id' => $rpl->id, 'grade' => 10],
            ['group_type' => 'kejuruan', 'active' => true]
        );

        Holiday::query()->firstOrCreate(
            ['semester_id' => $ganjil->id, 'date' => '2026-08-17'],
            ['type' => 'libur', 'note' => 'Hari Kemerdekaan RI']
        );

        // Jadwal Senin-Jumat sample
        foreach ([1, 2, 3, 4, 5] as $day) {
            Schedule::query()->firstOrCreate(
                [
                    'semester_id' => $ganjil->id,
                    'class_group_id' => $xtm1->id,
                    'day_of_week' => $day,
                    'period_start' => 1,
                    'period_end' => 3,
                ],
                [
                    'subject_id' => $day % 2 === 1 ? $gambarTeknik->id : $matematika->id,
                    'teacher_id' => $budiTeacher->id,
                    'starts_at' => '07:00:00',
                    'ends_at' => '09:15:00',
                    'room' => 'Bengkel TM 1',
                    'active' => true,
                ]
            );

            Schedule::query()->firstOrCreate(
                [
                    'semester_id' => $ganjil->id,
                    'class_group_id' => $xrpl1->id,
                    'day_of_week' => $day,
                    'period_start' => 1,
                    'period_end' => 3,
                ],
                [
                    'subject_id' => $pemrograman->id,
                    'teacher_id' => $day === 5 ? null : $sitiTeacher->id,
                    'starts_at' => '07:00:00',
                    'ends_at' => '09:15:00',
                    'room' => 'Lab RPL 1',
                    'active' => true,
                ]
            );
        }

        // Pastikan seluruh akun guru & wali kelas tersinkronisasi perannya meski seeder dipanggil dengan WithoutModelEvents
        $roleSync = app(RoleSyncService::class);
        foreach (Teacher::whereNotNull('user_id')->with('user')->get() as $teacher) {
            $roleSync->syncUserAutoRoles($teacher->user);
        }
    }
}
