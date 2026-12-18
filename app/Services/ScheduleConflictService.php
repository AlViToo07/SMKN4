<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class ScheduleConflictService
{
    /**
     * Check schedule rules & week-aware conflicts for overlapping blocks in the same semester & day.
     *
     * @param  array<string, mixed>  $data
     * @return array{errors: array<int, string>, warnings: array<int, string>}
     */
    public function check(array $data, ?int $ignoreScheduleId = null): array
    {
        $errors = [];
        $warnings = [];

        $periodStart = (int) $data['period_start'];
        $periodEnd = (int) $data['period_end'];
        $kind = (string) ($data['kind'] ?? Schedule::KIND_PELAJARAN);
        $recurrenceWeeks = (int) ($data['recurrence_weeks'] ?? 1);
        $anchorDate = $data['anchor_date'] ?? null;
        $replacesScheduleId = ! empty($data['replaces_schedule_id']) ? (int) $data['replaces_schedule_id'] : null;

        if (! array_key_exists($kind, Schedule::KINDS)) {
            $errors[] = 'Jenis jadwal tidak valid (harus pelajaran atau perwalian).';
        }

        if (! in_array($recurrenceWeeks, [1, 2], true)) {
            $errors[] = 'Frekuensi pengulangan jadwal harus 1 (mingguan) atau 2 (2 mingguan).';
        }

        if ($recurrenceWeeks === 2 && empty($anchorDate)) {
            $errors[] = 'Tanggal acuan pekan pertama (anchor_date) wajib diisi untuk jadwal 2-mingguan.';
        }

        if ($periodStart > $periodEnd) {
            $errors[] = 'Jam pelajaran mulai tidak boleh lebih besar dari jam selesai.';
        }

        if (strtotime((string) $data['starts_at']) >= strtotime((string) $data['ends_at'])) {
            $errors[] = 'Waktu mulai harus lebih awal dari waktu selesai.';
        }

        $semester = Semester::query()->find($data['semester_id'] ?? null);
        $classGroup = ClassGroup::query()->find($data['class_group_id'] ?? null);

        // Aturan khusus jadwal Perwalian (REQ-F-014 & REQ-F-025)
        if ($kind === Schedule::KIND_PERWALIAN) {
            $subject = ! empty($data['subject_id']) ? Subject::query()->find($data['subject_id']) : null;
            if (! $subject || mb_strtolower(trim($subject->name)) !== 'perwalian') {
                $errors[] = 'Jadwal Perwalian wajib menggunakan mata pelajaran "Perwalian".';
            }

            if ($recurrenceWeeks !== 2) {
                $errors[] = 'Jadwal Perwalian wajib berulang setiap 2 minggu (recurrence_weeks = 2).';
            }

            if ($classGroup) {
                if (! $classGroup->homeroom_teacher_id) {
                    $errors[] = "Rombel {$classGroup->name} belum memiliki Guru Wali. Tetapkan guru wali rombel terlebih dahulu.";
                } elseif (empty($data['teacher_id']) || (int) $data['teacher_id'] !== (int) $classGroup->homeroom_teacher_id) {
                    $errors[] = 'Guru pada jadwal Perwalian wajib sama dengan Guru Wali rombel tersebut.';
                }
            }

            if ($replacesScheduleId !== null) {
                $replaced = Schedule::query()->find($replacesScheduleId);
                if (! $replaced || ! $replaced->active || $replaced->isPerwalian()) {
                    $errors[] = 'Jadwal yang digantikan harus berupa jadwal pelajaran aktif.';
                } else {
                    $sameScope = (int) $replaced->semester_id === (int) $data['semester_id']
                        && (int) $replaced->class_group_id === (int) $data['class_group_id']
                        && (int) $replaced->day_of_week === (int) $data['day_of_week']
                        && (int) $replaced->period_start === $periodStart
                        && (int) $replaced->period_end === $periodEnd
                        && substr((string) $replaced->starts_at, 0, 5) === substr((string) $data['starts_at'], 0, 5)
                        && substr((string) $replaced->ends_at, 0, 5) === substr((string) $data['ends_at'], 0, 5);

                    if (! $sameScope) {
                        $errors[] = 'Perwalian pengganti wajib memiliki semester, rombel, hari, jam ke-, dan waktu mulai–selesai yang sama persis dengan pelajaran yang digantikan.';
                    }

                    $alreadyReplaced = Schedule::query()
                        ->where('replaces_schedule_id', $replacesScheduleId)
                        ->when($ignoreScheduleId !== null, fn ($q) => $q->whereKeyNot($ignoreScheduleId))
                        ->exists();

                    if ($alreadyReplaced) {
                        $errors[] = 'Pelajaran tersebut sudah memiliki jadwal perwalian pengganti.';
                    }
                }
            }
        } elseif ($replacesScheduleId !== null) {
            $errors[] = 'Hanya jadwal Perwalian yang dapat menggantikan pelajaran lain.';
        }

        $isActive = array_key_exists('active', $data) ? (bool) $data['active'] : true;
        if (! $isActive) {
            return ['errors' => $errors, 'warnings' => $warnings];
        }

        $overlapping = Schedule::query()
            ->where('semester_id', $data['semester_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('active', true)
            ->where('period_start', '<=', $periodEnd)
            ->where('period_end', '>=', $periodStart)
            ->when($ignoreScheduleId !== null, fn ($q) => $q->whereKeyNot($ignoreScheduleId))
            ->with(['subject', 'classGroup', 'semester'])
            ->get();

        $candidateAnchor = $this->resolveAnchorMonday($anchorDate, $semester?->starts_on);

        // Cek bentrok dengan memfilter pekan berlaku & pengecualian pasangan perwalian pengganti
        $weekOverlapping = $overlapping->filter(function (Schedule $other) use ($recurrenceWeeks, $candidateAnchor, $replacesScheduleId, $ignoreScheduleId): bool {
            // Pengecualian pasangan perwalian pengganti <-> pelajaran terganti
            if ($replacesScheduleId !== null && $other->id === $replacesScheduleId) {
                return false;
            }
            if ($ignoreScheduleId !== null && $other->replaces_schedule_id === $ignoreScheduleId) {
                return false;
            }

            $otherRecurrence = max(1, (int) ($other->recurrence_weeks ?: 1));
            $otherAnchor = $this->resolveAnchorMonday($other->anchor_date, $other->semester?->starts_on);

            return $this->weeksOverlap($recurrenceWeeks, $candidateAnchor, $otherRecurrence, $otherAnchor);
        });

        $classConflict = $weekOverlapping->firstWhere('class_group_id', (int) $data['class_group_id']);
        if ($classConflict) {
            $errors[] = sprintf(
                'Bentrok jadwal rombel pada jam ke-%d–%d (sudah ada %s).',
                $classConflict->period_start,
                $classConflict->period_end,
                $classConflict->subject?->name ?? 'mapel lain'
            );
        }

        if (! empty($data['teacher_id'])) {
            $teacherConflict = $weekOverlapping->firstWhere('teacher_id', (int) $data['teacher_id']);
            if ($teacherConflict) {
                $errors[] = sprintf(
                    'Bentrok jadwal guru pada jam ke-%d–%d (mengajar %s di %s).',
                    $teacherConflict->period_start,
                    $teacherConflict->period_end,
                    $teacherConflict->subject?->name ?? 'mapel',
                    $teacherConflict->classGroup?->name ?? 'rombel lain'
                );
            }
        }

        $room = trim((string) ($data['room'] ?? ''));
        if ($room !== '') {
            $roomLower = mb_strtolower($room);
            $roomConflict = $weekOverlapping->first(
                fn (Schedule $other) => mb_strtolower(trim((string) $other->room)) === $roomLower
            );

            if ($roomConflict) {
                $warnings[] = sprintf(
                    'Peringatan ruangan: "%s" juga tercatat dipakai %s pada jam ke-%d–%d.',
                    $room,
                    $roomConflict->classGroup?->name ?? 'rombel lain',
                    $roomConflict->period_start,
                    $roomConflict->period_end
                );
            }
        }

        return [
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * Validate schedule data and throw ValidationException on blocking conflict.
     *
     * @return array<int, string> Non-blocking warnings
     */
    public function validateOrFail(array $data, ?int $ignoreScheduleId = null): array
    {
        $result = $this->check($data, $ignoreScheduleId);

        if ($result['errors'] !== []) {
            throw ValidationException::withMessages([
                'schedule' => $result['errors'],
            ]);
        }

        return $result['warnings'];
    }

    public function weeksOverlap(
        int $recA,
        ?CarbonInterface $anchorA,
        int $recB,
        ?CarbonInterface $anchorB
    ): bool {
        if ($recA <= 1 || $recB <= 1) {
            return true;
        }

        if (! $anchorA || ! $anchorB) {
            return true;
        }

        $weeksDiff = abs(intdiv((int) $anchorA->diffInDays($anchorB, false), 7));
        $gcd = $this->gcd($recA, $recB);

        return ($weeksDiff % $gcd) === 0;
    }

    private function resolveAnchorMonday(mixed $anchorDate, mixed $semesterStart): ?Carbon
    {
        $raw = $anchorDate ?: $semesterStart;
        if (! $raw) {
            return null;
        }

        $carbon = $raw instanceof CarbonInterface ? $raw : Carbon::parse((string) $raw);

        return Carbon::parse($carbon->toDateString())->startOfWeek(CarbonInterface::MONDAY);
    }

    private function gcd(int $a, int $b): int
    {
        while ($b !== 0) {
            [$a, $b] = [$b, $a % $b];
        }

        return max(1, $a);
    }
}
