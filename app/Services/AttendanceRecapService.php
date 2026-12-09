<?php

namespace App\Services;

use App\Models\ClassGroup;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceRecapService
{
    public function recapForRange(ClassGroup $classGroup, CarbonInterface $start, CarbonInterface $end): Collection
    {
        return DB::table('students as s')
            ->leftJoin('daily_attendances as d', function ($join) use ($classGroup, $start, $end): void {
                $join->on('d.class_group_id', '=', 's.class_group_id')
                    ->where('d.class_group_id', '=', $classGroup->id)
                    ->whereBetween('d.date', [$start->toDateString(), $end->toDateString()]);
            })
            ->leftJoin('attendance_records as r', function ($join): void {
                $join->on('r.daily_attendance_id', '=', 'd.id')
                    ->on('r.student_id', '=', 's.id');
            })
            ->where('s.class_group_id', $classGroup->id)
            ->whereNull('s.deleted_at')
            ->where('s.active', true)
            ->groupBy('s.id', 's.student_no', 's.name')
            ->orderBy('s.name')
            ->select([
                's.id as student_id',
                's.student_no',
                's.name',
                DB::raw("COALESCE(SUM(CASE WHEN r.status = 'H' THEN 1 ELSE 0 END), 0) as hadir"),
                DB::raw("COALESCE(SUM(CASE WHEN r.status = 'I' THEN 1 ELSE 0 END), 0) as izin"),
                DB::raw("COALESCE(SUM(CASE WHEN r.status = 'S' THEN 1 ELSE 0 END), 0) as sakit"),
                DB::raw("COALESCE(SUM(CASE WHEN r.status = 'A' THEN 1 ELSE 0 END), 0) as alpa"),
                DB::raw("COALESCE(SUM(CASE WHEN r.status = 'D' THEN 1 ELSE 0 END), 0) as dispensasi"),
            ])
            ->get();
    }
}
