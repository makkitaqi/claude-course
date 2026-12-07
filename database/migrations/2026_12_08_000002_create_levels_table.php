<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            // السعر بالريال السعودي
            $table->decimal('price', 10, 2)->default(0);
            // نسبة الإكمال (٪) المطلوبة في هذا المستوى لفتح المستوى التالي
            $table->unsignedTinyInteger('unlock_threshold')->default(80);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['course_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('levels');
    }
};
