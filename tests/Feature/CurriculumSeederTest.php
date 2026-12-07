<?php

use App\Enums\ExerciseType;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Module;
use Database\Seeders\CurriculumSeeder;

it('loads the Annex 1 curriculum', function () {
    $this->seed(CurriculumSeeder::class);

    $course = Course::sole();

    expect($course->is_published)->toBeTrue()
        ->and($course->levels->pluck('title')->all())->toBe(['الأساسيات', 'الاستخدام اليومي', 'سير العمل الاحترافي', 'المتقدم'])
        ->and(Level::withCount('modules')->orderBy('position')->pluck('modules_count')->all())->toBe([2, 3, 3, 4])
        ->and(Module::count())->toBe(12)
        ->and(Lesson::count())->toBe(40)
        ->and(Exercise::count())->toBe(12);
});

it('orders modules and lessons as in the curriculum', function () {
    $this->seed(CurriculumSeeder::class);

    $firstLevel = Level::orderBy('position')->first();
    $firstModule = $firstLevel->modules->first();

    expect($firstModule->title)->toBe('التعرف على Claude')
        ->and($firstModule->lessons->pluck('title')->all())
        ->toBe(['ما الذكاء الاصطناعي التوليدي', 'كيف يعمل Claude', 'لماذا يخطئ (الهلوسة)', 'جولة في الواجهة'])
        ->and(Module::where('title', 'الجودة والأمان والمشروع الختامي')->sole()->exercises->first()->title)
        ->toBe('المشروع الختامي: أتمتة عملية متكررة');
});

it('opens only the first lesson as a free preview', function () {
    $this->seed(CurriculumSeeder::class);

    expect(Lesson::where('is_free_preview', true)->pluck('title')->all())->toBe(['ما الذكاء الاصطناعي التوليدي']);
});

it('marks file-based exercises', function () {
    $this->seed(CurriculumSeeder::class);

    expect(Exercise::where('type', ExerciseType::File)->count())->toBe(3);
});

it('does not duplicate or overwrite the curriculum when run again', function () {
    $this->seed(CurriculumSeeder::class);
    Level::orderBy('position')->first()->update(['price' => 99]);

    $this->seed(CurriculumSeeder::class);

    expect(Course::count())->toBe(1)
        ->and(Lesson::count())->toBe(40)
        ->and(Level::orderBy('position')->first()->price)->toBe('99.00');
});
