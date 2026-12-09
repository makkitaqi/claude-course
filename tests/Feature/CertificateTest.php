<?php

use App\Enums\EntitlementSource;
use App\Enums\SubmissionStatus;
use App\Filament\Pages\CertificateSettings;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Notifications\CertificateIssued;
use App\Services\Certificates;
use App\Services\Checkout;
use App\Services\Submissions;
use Database\Seeders\CurriculumSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    Storage::fake('local');
    Notification::fake();

    $this->course = Course::firstOrFail();
    $this->student = User::factory()->student()->create(['name' => 'عبدالله المطيري']);
    app(Checkout::class)->grantCourse($this->student, $this->course, EntitlementSource::Purchase);
    $this->admin = User::factory()->admin()->create();
});

/**
 * يكمل كل الدروس ويقبل كل التمارين عدا التمرين المحدد (إن وُجد).
 */
function completeCourse(User $student, ?Exercise $except = null): void
{
    Lesson::pluck('id')->each(fn ($id) => LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $id, 'completed_at' => now()]));
    Exercise::when($except, fn ($q) => $q->whereKeyNot($except->id))->pluck('id')
        ->each(fn ($id) => $student->submissions()->create(['exercise_id' => $id, 'content' => 'إجابة', 'status' => SubmissionStatus::Approved]));
}

it('issues the course certificate once the last exercise is accepted', function () {
    $last = Exercise::latest('id')->firstOrFail();
    completeCourse($this->student, except: $last);
    $submission = $this->student->submissions()->create(['exercise_id' => $last->id, 'content' => 'إجابة', 'status' => SubmissionStatus::Pending]);

    expect(Certificate::count())->toBe(0);

    app(Submissions::class)->review($submission, $this->admin, SubmissionStatus::Approved, null);

    $certificate = Certificate::sole();
    expect($certificate->user_id)->toBe($this->student->id)
        ->and($certificate->course_id)->toBe($this->course->id)
        ->and($certificate->serial)->toMatch('/^DHK-\d{4}-[A-HJ-NP-Z2-9]{8}$/');

    Storage::disk('local')->assertExists($certificate->pdf_path);
    expect(Storage::disk('local')->get($certificate->pdf_path))->toStartWith('%PDF');
    Notification::assertSentTo($this->student, CertificateIssued::class);
});

it('issues the certificate when the last lesson is completed', function () {
    completeCourse($this->student);
    $lastLesson = Lesson::latest('id')->firstOrFail();
    LessonProgress::where('lesson_id', $lastLesson->id)->delete();

    $this->actingAs($this->student)->post(route('lessons.complete', $lastLesson));

    expect(Certificate::where('user_id', $this->student->id)->exists())->toBeTrue();
});

it('waits until every exercise is accepted', function () {
    completeCourse($this->student, except: Exercise::firstOrFail());

    expect(app(Certificates::class)->issueIfEligible($this->student, $this->course))->toBeNull()
        ->and(Certificate::count())->toBe(0);
});

it('never issues the same certificate twice', function () {
    completeCourse($this->student);

    app(Certificates::class)->issueIfEligible($this->student, $this->course);
    app(Certificates::class)->issueIfEligible($this->student, $this->course);

    expect(Certificate::count())->toBe(1);
    Notification::assertSentToTimes($this->student, CertificateIssued::class, 1);
});

it('lets the student download the certificate from the dashboard', function () {
    completeCourse($this->student);
    $certificate = app(Certificates::class)->issueIfEligible($this->student, $this->course);

    $this->actingAs($this->student)->get('/dashboard')
        ->assertSee('شهادتك جاهزة')
        ->assertSee($certificate->serial)
        ->assertSee(route('certificate.download'), false);

    $response = $this->actingAs($this->student)->get(route('certificate.download'))->assertOk();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

it('shows the certificate progress before it is issued', function () {
    $this->actingAs($this->student)->get('/dashboard')
        ->assertSee('شهادة إتمام الدورة')
        ->assertSee('0 من 40')
        ->assertSee('0 من 12');
});

it('verifies a certificate publicly by its serial', function () {
    completeCourse($this->student);
    $certificate = app(Certificates::class)->issueIfEligible($this->student, $this->course);

    $this->get(route('certificates.verify', strtolower($certificate->serial)))
        ->assertOk()
        ->assertSee('شهادة صحيحة')
        ->assertSee('عبدالله المطيري')
        ->assertSee($this->course->title);

    $this->get(route('certificates.lookup', ['serial' => ' '.strtolower($certificate->serial)]))
        ->assertRedirect(route('certificates.verify', $certificate->serial));

    $this->get(route('certificates.verify', 'DHK-2026-NOTFOUND'))
        ->assertNotFound()
        ->assertSee('لم نجد شهادة');
});

it('lets the admin edit the certificate text', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin, 'admin');

    Livewire::test(CertificateSettings::class)
        ->fillForm(['title' => 'شهادة إتقان', 'signer_name' => 'أ. محمد العتيبي'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(Certificates::class)->settings())
        ->title->toBe('شهادة إتقان')
        ->signer_name->toBe('أ. محمد العتيبي')
        ->signer_title->toBe('مدرّب الدورة');
});

it('previews the certificate for the admin', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin, 'admin');

    Livewire::test(CertificateSettings::class)
        ->callAction('preview')
        ->assertFileDownloaded('certificate-preview.pdf');
});

it('lists issued certificates for the admin', function () {
    completeCourse($this->student);
    $certificate = app(Certificates::class)->issueIfEligible($this->student, $this->course);
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin, 'admin');

    $this->get('/admin/certificates')->assertOk()->assertSee($certificate->serial);
    $this->get(route('filament.admin.certificates.pdf', $certificate))->assertOk();
});
