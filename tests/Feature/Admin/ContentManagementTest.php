<?php

use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Lessons\LessonResource;
use App\Filament\Resources\Levels\Pages\CreateLevel;
use App\Filament\Resources\Levels\Pages\EditLevel;
use App\Filament\Resources\Levels\RelationManagers\ModulesRelationManager;
use App\Filament\Resources\Modules\Pages\EditModule;
use App\Filament\Resources\Modules\RelationManagers\LessonsRelationManager;
use App\Filament\Widgets\LatestStudents;
use App\Filament\Widgets\LessonsByLevelChart;
use App\Filament\Widgets\PlatformStats;
use App\Filament\Widgets\RegistrationsChart;
use App\Filament\Widgets\WelcomeBanner;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Module;
use App\Models\User;
use Database\Seeders\CurriculumSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin, 'admin');
});

it('renders every content page for the admin', function (string $url) {
    $this->seed(CurriculumSeeder::class);

    $this->get($url)->assertOk();
})->with([
    'dashboard' => '/admin',
    'courses' => '/admin/courses',
    'levels' => '/admin/levels',
    'modules' => '/admin/modules',
    'lessons' => '/admin/lessons',
    'new course' => '/admin/courses/create',
    'new level' => '/admin/levels/create',
    'new module' => '/admin/modules/create',
    'new lesson' => '/admin/lessons/create',
]);

it('renders the edit pages of seeded content', function () {
    $this->seed(CurriculumSeeder::class);

    $this->get('/admin/courses/'.Course::first()->id.'/edit')->assertOk()->assertSee('المستويات');
    $this->get('/admin/levels/'.Level::first()->id.'/edit')->assertOk()->assertSee('الوحدات');
    $this->get('/admin/modules/'.Module::first()->id.'/edit')->assertOk()->assertSee('الدروس');
    $this->get('/admin/lessons/'.Lesson::first()->id.'/edit')->assertOk();
});

it('creates a course', function () {
    Livewire::test(CreateCourse::class)
        ->fillForm([
            'title' => 'دورة تجريبية',
            'slug' => 'test-course',
            'description' => 'وصف',
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Course::where('slug', 'test-course')->exists())->toBeTrue();
});

it('requires a unique latin slug for the course', function () {
    Course::factory()->create(['slug' => 'taken']);

    Livewire::test(CreateCourse::class)
        ->fillForm(['title' => 'دورة', 'slug' => 'taken'])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    Livewire::test(CreateCourse::class)
        ->fillForm(['title' => 'دورة', 'slug' => 'مسافة وعربي'])
        ->call('create')
        ->assertHasFormErrors(['slug']);
});

it('creates a level at the end of its course with the default unlock threshold', function () {
    $course = Course::factory()->create();
    Level::factory()->for($course)->count(2)->create();

    Livewire::test(CreateLevel::class)
        ->fillForm(['course_id' => $course->id, 'title' => 'مستوى جديد', 'price' => 149])
        ->call('create')
        ->assertHasNoFormErrors();

    $level = Level::where('title', 'مستوى جديد')->sole();

    expect($level->position)->toBe(3)
        ->and($level->unlock_threshold)->toBe(80)
        ->and($level->price)->toBe('149.00');
});

it('keeps the unlock threshold between 1 and 100', function () {
    $level = Level::factory()->create();

    Livewire::test(EditLevel::class, ['record' => $level->getRouteKey()])
        ->fillForm(['unlock_threshold' => 120])
        ->call('save')
        ->assertHasFormErrors(['unlock_threshold' => 'max']);
});

it('adds a module to a level from the level page', function () {
    $level = Level::factory()->create();

    Livewire::test(ModulesRelationManager::class, ['ownerRecord' => $level, 'pageClass' => EditLevel::class])
        ->callAction(TestAction::make('create')->table(), ['title' => 'وحدة جديدة', 'live_session_url' => 'https://meet.example.com/abc'])
        ->assertHasNoFormErrors();

    expect($level->modules()->sole())
        ->title->toBe('وحدة جديدة')
        ->live_session_url->toBe('https://meet.example.com/abc')
        ->position->toBe(1);
});

it('adds a lesson with attachments to a module', function () {
    $module = Module::factory()->create();

    Livewire::test(LessonsRelationManager::class, ['ownerRecord' => $module, 'pageClass' => EditModule::class])
        ->callAction(TestAction::make('create')->table(), [
            'title' => 'درس جديد',
            'summary' => 'ملخص',
            'is_free_preview' => true,
            'resources' => [['title' => 'ملف التمرين', 'url' => 'https://example.com/file.pdf']],
        ])
        ->assertHasNoFormErrors();

    $lesson = $module->lessons()->sole();

    expect($lesson->is_free_preview)->toBeTrue()
        ->and($lesson->resources)->toBe([['title' => 'ملف التمرين', 'url' => 'https://example.com/file.pdf']]);
});

it('reorders lessons by dragging in the module page', function () {
    $module = Module::factory()->create();
    [$first, $second, $third] = Lesson::factory()->for($module)->count(3)->create();

    Livewire::test(LessonsRelationManager::class, ['ownerRecord' => $module, 'pageClass' => EditModule::class])
        ->call('reorderTable', [$third->id, $first->id, $second->id]);

    expect($module->lessons()->pluck('id')->all())->toBe([$third->id, $first->id, $second->id]);
});

it('soft deletes a course and can restore it', function () {
    $course = Course::factory()->create();

    Livewire::test(EditCourse::class, ['record' => $course->getRouteKey()])
        ->callAction('delete');

    expect($course->fresh()->trashed())->toBeTrue();

    Livewire::test(EditCourse::class, ['record' => $course->getRouteKey()])
        ->callAction('restore');

    expect($course->fresh()->trashed())->toBeFalse();
});

it('shows platform counts on the admin dashboard', function () {
    $this->seed(CurriculumSeeder::class);
    User::factory()->student()->count(3)->create();

    Livewire::test(PlatformStats::class)
        ->assertOk()
        ->assertSee('الطلاب')
        ->assertSee('منهم 3 هذا الأسبوع')
        ->assertSee('40 درساً بلا فيديو')
        ->assertSee('لم يشترك أحد بعد')
        ->assertSee('لا تسليمات جديدة');
});

it('greets the admin with what needs attention', function () {
    $this->seed(CurriculumSeeder::class);

    Livewire::test(WelcomeBanner::class)
        ->assertOk()
        ->assertSee('مرحباً')
        ->assertSee('لا توجد تسليمات بانتظار المراجعة.')
        ->assertSee('40 درساً تنتظر رفع الفيديو.')
        ->assertSee(LessonResource::getUrl('create'), false);
});

it('charts student registrations and lessons per level', function () {
    $this->seed(CurriculumSeeder::class);
    User::factory()->student()->count(2)->create();

    Livewire::test(RegistrationsChart::class)->assertOk()->assertSee('تسجيلات الطلاب');
    Livewire::test(LessonsByLevelChart::class)->assertOk()->assertSee('الدروس حسب المستوى')->assertSee('الأساسيات');
});

it('lists the latest students but not admins on the admin dashboard', function () {
    $student = User::factory()->student()->create(['name' => 'نورة القحطاني']);

    Livewire::test(LatestStudents::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$student])
        ->assertCanNotSeeTableRecords([$this->admin])
        ->assertSee('أحدث الطلاب');
});

it('renders the admin dashboard with the brand logo and no external avatar service', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertSee('favicon.svg', false)
        ->assertSee('Alexandria', false)
        ->assertDontSee('ui-avatars.com', false)
        ->assertDontSee('fonts.bunny.net', false);
});
