<?php

use App\Enums\EntitlementSource;
use App\Enums\ExerciseType;
use App\Enums\SubmissionStatus;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\Submission;
use App\Models\User;
use App\Services\Checkout;
use Database\Seeders\CurriculumSeeder;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    Storage::fake('local');
    Notification::fake();

    $this->course = Course::firstOrFail();
    $this->student = User::factory()->student()->create();
    app(Checkout::class)->grantCourse($this->student, $this->course, EntitlementSource::Purchase);
    $this->admin = User::factory()->admin()->create();

    $this->textExercise = Exercise::where('type', ExerciseType::Text)->firstOrFail();
    $this->fileExercise = Exercise::where('type', ExerciseType::File)->firstOrFail();
});

it('shows the exercise with its instructions and a form to the subscriber', function () {
    $this->actingAs($this->student)->get(route('exercises.show', $this->textExercise))
        ->assertOk()
        ->assertSee($this->textExercise->title)
        ->assertSee('المطلوب')
        ->assertSee('أرسل للمراجعة')
        ->assertSee('لم ترسل هذا التمرين بعد.');
});

it('keeps exercises for subscribers only', function () {
    $visitor = User::factory()->student()->create();

    $this->actingAs($visitor)->get(route('exercises.show', $this->textExercise))
        ->assertForbidden()
        ->assertSee('هذا المحتوى للمشتركين في الدورة');

    $this->actingAs($visitor)->post(route('exercises.submit', $this->textExercise), ['content' => str_repeat('إجابة ', 10)])
        ->assertForbidden();
});

it('sends a written answer for review and alerts the admins', function () {
    $this->actingAs($this->student)
        ->post(route('exercises.submit', $this->textExercise), ['content' => 'كتبت طلباً كاملاً فيه السياق والمهمة والصيغة والمثال.'])
        ->assertRedirect(route('exercises.show', $this->textExercise))
        ->assertSessionHas('status');

    $submission = Submission::sole();
    expect($submission->status)->toBe(SubmissionStatus::Pending)
        ->and($submission->user_id)->toBe($this->student->id);

    Notification::assertSentTo($this->admin, DatabaseNotification::class);
    Notification::assertNotSentTo($this->student, DatabaseNotification::class);
});

it('asks for a real answer', function () {
    $this->actingAs($this->student)
        ->post(route('exercises.submit', $this->textExercise), ['content' => 'قصير'])
        ->assertSessionHasErrors('content');

    expect(Submission::count())->toBe(0);
});

it('accepts a file for file exercises and keeps it private', function () {
    $this->actingAs($this->student)
        ->post(route('exercises.submit', $this->fileExercise), [
            'file' => UploadedFile::fake()->create('تقرير المبيعات.xlsx', 300),
            'content' => 'نظّفت الملف واستخرجت الأرقام.',
        ])
        ->assertSessionHasNoErrors();

    $submission = Submission::sole();
    Storage::disk('local')->assertExists($submission->file_path);
    expect($submission->file_path)->toStartWith("submissions/{$this->student->id}/");

    $this->actingAs($this->student)->get(route('submissions.file', $submission))->assertOk();
    $this->actingAs(User::factory()->student()->create())->get(route('submissions.file', $submission))->assertNotFound();
});

it('refuses unsafe file types', function () {
    $this->actingAs($this->student)
        ->post(route('exercises.submit', $this->fileExercise), ['file' => UploadedFile::fake()->create('virus.exe', 10)])
        ->assertSessionHasErrors(['file' => 'نوع الملف غير مقبول.']);
});

it('waits for the review before another submission, then allows a revision', function () {
    $this->actingAs($this->student)->post(route('exercises.submit', $this->textExercise), ['content' => str_repeat('إجابتي الأولى ', 3)]);
    $this->actingAs($this->student)->post(route('exercises.submit', $this->textExercise), ['content' => str_repeat('إجابة ثانية ', 3)])
        ->assertSessionHasErrors('submission');

    $this->actingAs($this->student)->get(route('exercises.show', $this->textExercise))
        ->assertSee('تمرينك عند فريق الدورة للمراجعة')
        ->assertDontSee('أرسل للمراجعة');

    Submission::sole()->update(['status' => SubmissionStatus::NeedsRevision, 'feedback' => 'أضف مثالاً من عملك.']);

    $this->actingAs($this->student)->get(route('exercises.show', $this->textExercise))
        ->assertSee('أضف مثالاً من عملك.')
        ->assertSee('أرسل النسخة المعدّلة');

    $this->actingAs($this->student)->post(route('exercises.submit', $this->textExercise), ['content' => str_repeat('إجابة معدّلة ', 3)])
        ->assertSessionHasNoErrors();

    expect(Submission::count())->toBe(2);
});

it('links each unit exercise from the lesson list', function () {
    $lesson = $this->textExercise->module->lessons()->first();

    $this->actingAs($this->student)->get(route('lessons.show', $lesson))
        ->assertOk()
        ->assertSee(route('exercises.show', $this->textExercise), false);
});
