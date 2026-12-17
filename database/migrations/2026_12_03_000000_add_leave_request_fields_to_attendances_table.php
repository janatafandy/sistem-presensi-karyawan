<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->date('leave_start_date')->nullable()->after('reason');
            $table->date('leave_end_date')->nullable()->after('leave_start_date');
            $table->unsignedSmallInteger('leave_days')->nullable()->after('leave_end_date');
            $table->string('leave_status')->nullable()->after('leave_days');
            $table->foreignId('leave_approved_by')->nullable()->after('leave_status')->constrained('users')->nullOnDelete();
            $table->timestamp('leave_approved_at')->nullable()->after('leave_approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('leave_approved_by');
            $table->dropColumn([
                'leave_start_date',
                'leave_end_date',
                'leave_days',
                'leave_status',
                'leave_approved_at',
            ]);
        });
    }
};
