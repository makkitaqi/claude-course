<?php

use App\Enums\EntitlementSource;
use App\Models\Course;
use App\Models\Level;
use App\Models\User;
use Database\Seeders\CurriculumSeeder;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    $this->student = User::factory()->student()->create(['name' => 'سارة أحمد']);
});

it('shows a new student their path from zero', function () {
    $this->actingAs($this->student)->get('/dashboard')
        ->assertOk()
        ->assertSee('مرحباً، سارة')
        ->assertSee('مسار التعلم')
        ->assertSee('من 40')
        ->assertSee('غير مشترك')
        ->assertSee('ما الذكاء الاصطناعي التوليدي')
        ->assertSee('لا توجد جلسات مباشرة مجدولة حالياً.');
});

it('tracks progress inside an enrolled level and moves to the next lesson', function () {
    $level = Level::where('position', 1)->firstOrFail();
    $lessons = $level->lessons()->orderBy('modules.position')->orderBy('lessons.position')->get();

    $this->student->entitlements()->create([
        'level_id' => $level->id,
        'source' => EntitlementSource::Manual,
        'granted_at' => now(),
    ]);

    foreach ($lessons->take(2) as $lesson) {
        $this->student->lessonProgress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);
    }

    $this->actingAs($this->student)->get('/dashboard')
        ->assertOk()
        ->assertSee('مشترك')
        ->assertSee('2 من 8')
        ->assertSee('aria-valuenow="25"', false)
        ->assertSeeInOrder(['الدرس التالي', $lessons[2]->title]);
});

it('lists live sessions the admin scheduled', function () {
    $module = Course::first()->levels()->first()->modules()->first();
    $module->update(['live_session_url' => 'https://meet.example.test/session']);

    $this->actingAs($this->student)->get('/dashboard')
        ->assertOk()
        ->assertSee('https://meet.example.test/session', false)
        ->assertDontSee('لا توجد جلسات مباشرة مجدولة حالياً.');
});
