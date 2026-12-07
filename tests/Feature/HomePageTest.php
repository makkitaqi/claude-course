<?php

use App\Models\Course;
use Database\Seeders\CurriculumSeeder;

it('shows the published curriculum to visitors without any video', function () {
    $this->seed(CurriculumSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('منهج الدورة')
        ->assertSee('4 مستويات و12 وحدة')
        ->assertSee('التعرف على Claude')
        ->assertSee('التمرين: أول محادثة وتقييم الجواب')
        ->assertDontSee('<video', false);
});

it('hides an unpublished course', function () {
    Course::factory()->create(['title' => 'دورة مخفية', 'is_published' => false]);

    $this->get('/')->assertOk()->assertDontSee('دورة مخفية')->assertSee('الدورة قيد الإعداد');
});
