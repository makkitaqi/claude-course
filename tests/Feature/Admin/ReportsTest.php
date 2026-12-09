<?php

use App\Enums\EntitlementSource;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\Checkout;
use Database\Seeders\CurriculumSeeder;
use Filament\Facades\Filament;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->admin()->create(), 'admin');
});

it('reports completion per level and where students stop', function () {
    $course = Course::firstOrFail();
    $course->update(['price' => 990]);
    $lessons = Lesson::query()->join('modules', 'modules.id', '=', 'lessons.module_id')->join('levels', 'levels.id', '=', 'modules.level_id')
        ->orderBy('levels.position')->orderBy('modules.position')->orderBy('lessons.position')->pluck('lessons.id', 'lessons.title');

    // ثلاثة مشتركين: اثنان أكملا أول درسين، وواحد أكمل الأول فقط
    foreach ([2, 2, 1] as $done) {
        $student = User::factory()->student()->create();
        app(Checkout::class)->grantCourse($student, $course, EntitlementSource::Purchase);
        foreach ($lessons->values()->take($done) as $lessonId) {
            LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $lessonId, 'completed_at' => now()]);
        }
    }

    $this->get('/admin/reports')
        ->assertOk()
        ->assertSee('إكمال المستويات')
        ->assertSee('الأساسيات')
        ->assertSee('أكثر الدروس تسرباً')
        ->assertSee($lessons->keys()[2])
        ->assertSee('الإيرادات الشهرية');
});

it('explains when there is no data yet', function () {
    $this->get('/admin/reports')->assertOk()->assertSee('لا يوجد مشتركون بعد.');
});
