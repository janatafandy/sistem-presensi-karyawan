<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable()->after('name');
            $table->string('division', 100)->nullable()->after('age');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->string('selfie_path')->nullable()->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('selfie_path');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['age', 'division']);
        });
    }
};
