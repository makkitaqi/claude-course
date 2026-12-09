<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * قرار المالك: شهادة واحدة للدورة كاملة بدلاً من شهادة لكل مستوى.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->after('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('level_id')->nullable()->change();
            $table->unique(['user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'course_id']);
            $table->dropConstrainedForeignId('course_id');
        });
    }
};
