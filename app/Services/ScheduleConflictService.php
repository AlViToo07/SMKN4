<?php

namespace App\Services;

use App\Models\Schedule;
use Illuminate\Validation\ValidationException;

class ScheduleConflictService
{
    /**
     * Check schedule conflicts for overlapping blocks in the same semester & day.
     *
     * @param  array{
     *   semester_id:int,
     *   class_group_id:int,
     *   teacher_id?:int|null,
     *   day_of_week:int,
     *   period_start:int,
     *   period_end:int,
     *   starts_at:string,
     *   ends_at:string,
     *   room?:string|null,
     *   active?:bool
     * }  $data
     * @return array{errors: array<int, string>, warnings: array<int, string>}
     */
    public function check(array $data, ?int $ignoreScheduleId = null): array
    {
        $errors = [];
        $warnings = [];

        $periodStart = (int) $data['period_start'];
        $periodEnd = (int) $data['period_end'];

        if ($periodStart > $periodEnd) {
            $errors[] = 'Jam pelajaran mulai tidak boleh lebih besar dari jam selesai.';
        }

        if (strtotime((string) $data['starts_at']) >= strtotime((string) $data['ends_at'])) {
            $errors[] = 'Waktu mulai harus lebih awal dari waktu selesai.';
        }

        $isActive = array_key_exists('active', $data) ? (bool) $data['active'] : true;
        if (! $isActive) {
            return ['errors' => $errors, 'warnings' => $warnings];
        }

        $baseQuery = Schedule::query()
            ->where('semester_id', $data['semester_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('active', true)
            ->where('period_start', '<=', $periodEnd)
            ->where('period_end', '>=', $periodStart);

        if ($ignoreScheduleId !== null) {
            $baseQuery->whereKeyNot($ignoreScheduleId);
        }

        $classConflict = (clone $baseQuery)
            ->where('class_group_id', $data['class_group_id'])
            ->with('subject')
            ->first();

        if ($classConflict) {
            $errors[] = sprintf(
                'Bentrok jadwal rombel pada jam ke-%d–%d (sudah ada %s).',
                $classConflict->period_start,
                $classConflict->period_end,
                $classConflict->subject?->name ?? 'mapel lain'
            );
        }

        if (! empty($data['teacher_id'])) {
            $teacherConflict = (clone $baseQuery)
                ->where('teacher_id', $data['teacher_id'])
                ->with(['classGroup', 'subject'])
                ->first();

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
            $roomConflict = (clone $baseQuery)
                ->whereRaw('LOWER(TRIM(room)) = ?', [mb_strtolower($room)])
                ->with('classGroup')
                ->first();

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
}
