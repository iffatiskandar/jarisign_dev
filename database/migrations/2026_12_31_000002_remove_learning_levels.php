<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('signs', function (Blueprint $table) {
            $table->dropColumn('level');
        });

        Schema::table('modules', function (Blueprint $table) {
            $table->dropColumn('level');
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn('level');
        });

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn('level');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE signs ADD CONSTRAINT signs_category_check CHECK (category IN ('alphabet', 'number'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE signs DROP CONSTRAINT IF EXISTS signs_category_check');
        }

        Schema::table('signs', function (Blueprint $table) {
            $table->string('level', 8)->default('L1');
        });

        Schema::table('modules', function (Blueprint $table) {
            $table->string('level', 8)->default('L1');
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->string('level', 8)->default('L1');
        });

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->string('level', 8)->default('L1');
        });
    }
};
