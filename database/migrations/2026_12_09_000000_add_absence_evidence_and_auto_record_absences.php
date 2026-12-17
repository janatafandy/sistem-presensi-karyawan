<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('absence_photo_path')->nullable()->after('selfie_path');
        });

        DB::table('attendances')
            ->whereIn('status', ['izin_pending', 'sakit_pending'])
            ->update([
                'status' => DB::raw("CASE WHEN status = 'izin_pending' THEN 'izin' ELSE 'sakit' END"),
                'leave_status' => null,
                'leave_approved_by' => null,
                'leave_approved_at' => null,
            ]);
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('absence_photo_path');
        });
    }
};
