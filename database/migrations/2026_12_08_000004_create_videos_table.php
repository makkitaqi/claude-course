<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // لا يُخزَّن هنا أي رابط عام للفيديو: فقط معرّفه عند مزوّد البث،
        // والرابط الموقّع يُولَّد عند الطلب (المرحلة 2).
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('provider_video_id');
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['provider', 'provider_video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
