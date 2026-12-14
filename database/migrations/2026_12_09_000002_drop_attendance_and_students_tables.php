<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Konsep baru: arsip jurnal pembelajaran. Tidak ada absensi, data siswa, dan wali kelas.
     */
    public function up(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('daily_attendances');
        Schema::dropIfExists('weekly_attendance_reviews');
        Schema::dropIfExists('students');

        // Dokumen absensi tidak ada lagi: bersihkan koreksi yang merujuknya.
        DB::table('correction_requests')
            ->whereIn('document_type', ['daily_attendance', 'weekly_review'])->delete();

        Schema::table('class_groups', function (Blueprint $table) {
            $table->dropForeign(['homeroom_teacher_id']);
            $table->dropColumn('homeroom_teacher_id');
        });

        // Role lama digabung/dihapus.
        $old = DB::table('roles')->whereIn('name', ['wali_kelas', 'waka_kepsek'])->pluck('id', 'name');
        if (isset($old['waka_kepsek'])) {
            DB::table('roles')->where('id', $old['waka_kepsek'])->update(['name' => 'waka_kurikulum']);
        }
        if (isset($old['wali_kelas'])) {
            DB::table('model_has_roles')->where('role_id', $old['wali_kelas'])->delete();
            DB::table('roles')->where('id', $old['wali_kelas'])->delete();
        }
    }

    public function down(): void
    {
        // Tidak dapat dikembalikan: tabel absensi dan siswa dihapus permanen.
    }
};
