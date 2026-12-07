<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // سجل كل إصدار لرابط تشغيل، لتتبع التسريب (المرحلة 2)
        Schema::create('video_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('device_hash', 64)->nullable();
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->index(['user_id', 'issued_at']);
            $table->index(['lesson_id', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_access_logs');
    }
};
