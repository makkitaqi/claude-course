<?php

use App\Enums\EntitlementSource;
use App\Enums\SubmissionStatus;
use App\Filament\Resources\Submissions\Pages\ListSubmissions;
use App\Filament\Resources\Submissions\Pages\ViewSubmission;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\User;
use App\Notifications\ExerciseReviewed;
use App\Services\Checkout;
use Database\Seeders\CurriculumSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    Storage::fake('local');
    Notification::fake();
    Filament::setCurrentPanel('admin');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin, 'admin');

    $this->student = User::factory()->student()->create(['name' => 'ليان القحطاني']);
    app(Checkout::class)->grantCourse($this->student, Course::firstOrFail(), EntitlementSource::Purchase);
    $this->submission = $this->student->submissions()->create([
        'exercise_id' => Exercise::firstOrFail()->id,
        'content' => 'إجابتي على التمرين.',
        'status' => SubmissionStatus::Pending,
    ]);
});

it('lists pending submissions first with a badge in the menu', function () {
    $this->get('/admin/submissions')->assertOk()->assertSee('مراجعة التمارين');

    Livewire::test(ListSubmissions::class)
        ->assertCanSeeTableRecords([$this->submission])
        ->assertSee('ليان القحطاني');

    expect(SubmissionResource::getNavigationBadge())->toBe('1');
});

it('shows the answer to review', function () {
    $this->get("/admin/submissions/{$this->submission->id}")
        ->assertOk()
        ->assertSee('إجابتي على التمرين.')
        ->assertSee('قبول التمرين')
        ->assertSee('طلب تعديل');
});

it('approves an exercise and emails the student', function () {
    Livewire::test(ViewSubmission::class, ['record' => $this->submission->getRouteKey()])
        ->callAction('approve', data: ['feedback' => 'عمل ممتاز، استمر.'])
        ->assertHasNoActionErrors();

    $submission = $this->submission->fresh();
    expect($submission->status)->toBe(SubmissionStatus::Approved)
        ->and($submission->feedback)->toBe('عمل ممتاز، استمر.')
        ->and($submission->reviewed_by)->toBe($this->admin->id)
        ->and($submission->reviewed_at)->not->toBeNull();

    Notification::assertSentTo($this->student, ExerciseReviewed::class, function (ExerciseReviewed $notification) {
        $mail = $notification->toMail($this->student);

        return str_contains($mail->subject, 'قُبل تمرينك') && in_array('عمل ممتاز، استمر.', $mail->introLines, true);
    });
});

it('requires feedback when asking for changes', function () {
    Livewire::test(ViewSubmission::class, ['record' => $this->submission->getRouteKey()])
        ->callAction('requestRevision', data: ['feedback' => ''])
        ->assertHasActionErrors(['feedback' => 'required']);

    Livewire::test(ViewSubmission::class, ['record' => $this->submission->getRouteKey()])
        ->callAction('requestRevision', data: ['feedback' => 'أضف مثالاً من عملك.']);

    expect($this->submission->fresh()->status)->toBe(SubmissionStatus::NeedsRevision);
    Notification::assertSentTo($this->student, ExerciseReviewed::class);
});

it('lets the admin download a submitted file', function () {
    Storage::disk('local')->put('submissions/1/report.pdf', '%PDF-1.4 test');
    $this->submission->update(['file_path' => 'submissions/1/report.pdf']);

    $this->get(route('filament.admin.submissions.file', $this->submission))->assertOk()->assertDownload('report.pdf');
});
