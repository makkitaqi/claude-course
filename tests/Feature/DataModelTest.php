<?php

use App\Enums\EntitlementSource;
use App\Enums\OrderStatus;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Entitlement;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\Module;
use App\Models\Order;
use App\Models\Submission;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\QueryException;

it('links course, levels, modules and lessons', function () {
    $lesson = Lesson::factory()->create();

    expect($lesson->module->level->course)->toBeInstanceOf(Course::class)
        ->and($lesson->module->level->lessons->pluck('id')->all())->toBe([$lesson->id]);
});

it('appends new items to the end of their parent', function () {
    $module = Module::factory()->create();
    $other = Module::factory()->create();

    $a = Lesson::factory()->for($module)->create();
    $b = Lesson::factory()->for($module)->create();
    $c = Lesson::factory()->for($other)->create();

    expect([$a->position, $b->position, $c->position])->toBe([1, 2, 1]);
});

it('soft deletes content', function () {
    $lesson = Lesson::factory()->create();

    $lesson->delete();

    expect(Lesson::count())->toBe(0)
        ->and(Lesson::withTrashed()->count())->toBe(1);
});

it('records what a student may watch through entitlements', function () {
    $user = User::factory()->create();
    $level = Level::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'items' => [['level_id' => $level->id, 'title' => $level->title, 'price' => '199.00']],
        'subtotal' => 199,
        'total' => 199,
        'status' => OrderStatus::Paid,
    ]);

    $user->entitlements()->create([
        'level_id' => $level->id,
        'source' => EntitlementSource::Purchase,
        'order_id' => $order->id,
        'granted_at' => now(),
    ]);

    expect($user->entitlements()->active()->sole()->level->is($level))->toBeTrue()
        ->and($order->currency)->toBe('SAR');
});

it('excludes expired entitlements', function () {
    $user = User::factory()->create();

    Entitlement::create([
        'user_id' => $user->id,
        'level_id' => Level::factory()->create()->id,
        'source' => EntitlementSource::Manual,
        'granted_at' => now()->subYear(),
        'expires_at' => now()->subDay(),
    ]);

    expect($user->entitlements()->active()->count())->toBe(0);
});

it('allows only one entitlement per student and level', function () {
    $user = User::factory()->create();
    $level = Level::factory()->create();
    $data = ['user_id' => $user->id, 'level_id' => $level->id, 'source' => EntitlementSource::Manual, 'granted_at' => now()];

    Entitlement::create($data);
    Entitlement::create($data);
})->throws(QueryException::class);

it('keeps one progress row per student and lesson', function () {
    $user = User::factory()->create();
    $lesson = Lesson::factory()->create();

    LessonProgress::create(['user_id' => $user->id, 'lesson_id' => $lesson->id, 'last_position_seconds' => 30]);
    LessonProgress::create(['user_id' => $user->id, 'lesson_id' => $lesson->id, 'last_position_seconds' => 60]);
})->throws(QueryException::class);

it('stores submissions with their reviewer', function () {
    $student = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $submission = Submission::create([
        'exercise_id' => Exercise::factory()->create()->id,
        'user_id' => $student->id,
        'content' => 'حلّي',
        'status' => 'approved',
        'reviewed_by' => $admin->id,
    ]);

    expect($submission->reviewer->is($admin))->toBeTrue()
        ->and($student->submissions()->count())->toBe(1);
});

it('gives each certificate a unique serial', function () {
    $user = User::factory()->create();

    Certificate::create(['user_id' => $user->id, 'level_id' => Level::factory()->create()->id, 'serial' => 'AI-0001', 'issued_at' => now()]);
    Certificate::create(['user_id' => $user->id, 'level_id' => Level::factory()->create()->id, 'serial' => 'AI-0001', 'issued_at' => now()]);
})->throws(QueryException::class);

it('stores only the provider id of a video, never a public link', function () {
    $video = Video::create(['provider' => 'bunny', 'provider_video_id' => 'abc-123']);

    expect(array_keys($video->fresh()->getAttributes()))
        ->not->toContain('url')
        ->not->toContain('public_url');
});

it('hides the two-factor secret when a user is serialized', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->toArray())->not->toHaveKey('app_authentication_secret')
        ->not->toHaveKey('password');
});

it('scopes students without depending on the current guard', function () {
    $student = User::factory()->student()->create();
    User::factory()->admin()->create();

    expect(User::students()->pluck('id')->all())->toBe([$student->id]);
});
