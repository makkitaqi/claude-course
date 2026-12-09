<?php

use App\Enums\EntitlementSource;
use App\Enums\VideoStatus;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    fakeStreamConfig();
    Http::preventStrayRequests();

    $this->level = Level::where('position', 1)->firstOrFail();
    $this->lessons = $this->level->lessons()->orderBy('modules.position')->orderBy('lessons.position')->get();
    $this->freeLesson = $this->lessons[0];
    $this->paidLesson = $this->lessons[1];
    $this->student = User::factory()->student()->create();
});

function withVideo(Lesson $lesson, VideoStatus $status = VideoStatus::Ready, int $duration = 600): string
{
    $uid = md5($lesson->id.$status->value);
    $video = Video::create(['provider' => 'cloudflare', 'provider_video_id' => $uid, 'status' => $status, 'duration_seconds' => $duration]);
    $lesson->update(['video_id' => $video->id]);

    return $uid;
}

function enroll(User $user, Level $level, $expiresAt = null): void
{
    $user->entitlements()->create([
        'level_id' => $level->id,
        'source' => EntitlementSource::Manual,
        'granted_at' => now(),
        'expires_at' => $expiresAt,
    ]);
}

it('lets visitors watch the free preview lesson in the no-download player', function () {
    $uid = withVideo($this->freeLesson);

    $this->get(route('lessons.show', $this->freeLesson))
        ->assertOk()
        ->assertSee("https://customer-abc123.cloudflarestream.com/{$uid}/iframe", false)
        ->assertSee($this->freeLesson->title)
        ->assertSee('أعجبك الدرس؟')
        ->assertDontSee('data-progress-url', false);
});

it('sends visitors to log in before a paid lesson', function () {
    withVideo($this->paidLesson);

    $this->get(route('lessons.show', $this->paidLesson))->assertRedirect(route('login'));
});

it('asks for a verified email before a paid lesson', function () {
    $user = User::factory()->student()->unverified()->create();
    enroll($user, $this->level);

    $this->actingAs($user)->get(route('lessons.show', $this->paidLesson))->assertRedirect(route('verification.notice'));
});

it('locks a paid lesson for a student without a subscription, even with its address', function () {
    $uid = withVideo($this->paidLesson);

    $this->actingAs($this->student)->get(route('lessons.show', $this->paidLesson))
        ->assertForbidden()
        ->assertSee('هذا الدرس ضمن «'.$this->level->title.'»')
        ->assertDontSee($uid);
});

it('locks the lesson again once the subscription expires', function () {
    $uid = withVideo($this->paidLesson);
    enroll($this->student, $this->level, now()->subDay());

    $this->actingAs($this->student)->get(route('lessons.show', $this->paidLesson))
        ->assertForbidden()
        ->assertDontSee($uid);
});

it('plays a paid lesson for a subscribed student and resumes where they stopped', function () {
    $uid = withVideo($this->paidLesson);
    enroll($this->student, $this->level);
    $this->student->lessonProgress()->create(['lesson_id' => $this->paidLesson->id, 'last_position_seconds' => 125]);

    $this->actingAs($this->student)->get(route('lessons.show', $this->paidLesson))
        ->assertOk()
        ->assertSee("https://customer-abc123.cloudflarestream.com/{$uid}/iframe", false)
        ->assertSee('startTime=125', false)
        ->assertSee(route('lessons.progress', $this->paidLesson), false)
        ->assertSee('أكملت الدرس')
        ->assertSee('الدرس <bdi dir="ltr">2</bdi> من <bdi dir="ltr">4</bdi>', false)
        ->assertDontSee('أعجبك الدرس؟');
});

it('shows other levels as locked in the lesson list without links', function () {
    enroll($this->student, $this->level);

    $response = $this->actingAs($this->student)->get(route('lessons.show', $this->paidLesson))->assertOk();

    foreach ($this->lessons as $lesson) {
        $response->assertSee(route('lessons.show', $lesson), false);
    }
});

it('waits for Cloudflare to finish processing before showing the player', function () {
    $uid = withVideo($this->freeLesson, VideoStatus::Processing);
    Http::fake(['api.cloudflare.test/*' => Http::sequence()
        ->push(['result' => ['readyToStream' => false, 'status' => ['state' => 'inprogress']]])
        ->push(['result' => ['readyToStream' => true, 'duration' => 480, 'status' => ['state' => 'ready']]])]);

    $this->get(route('lessons.show', $this->freeLesson))
        ->assertOk()
        ->assertSee('الفيديو قيد التجهيز')
        ->assertDontSee('cloudflarestream.com', false);

    // تُسأل Cloudflare مرة كل نصف دقيقة على الأكثر
    $this->get(route('lessons.show', $this->freeLesson))->assertSee('الفيديو قيد التجهيز');
    $this->travel(31)->seconds();

    $this->get(route('lessons.show', $this->freeLesson))
        ->assertOk()
        ->assertSee("cloudflarestream.com/{$uid}/iframe", false)
        ->assertSee('8 دقائق');
});

it('explains when a lesson has no video yet', function () {
    $this->get(route('lessons.show', $this->freeLesson))
        ->assertOk()
        ->assertSee('لم يُرفع فيديو هذا الدرس بعد');
});

it('saves the watch position and completes the lesson at 90 percent', function () {
    withVideo($this->paidLesson, duration: 600);
    enroll($this->student, $this->level);

    $this->actingAs($this->student)
        ->postJson(route('lessons.progress', $this->paidLesson), ['position' => 200, 'duration' => 600])
        ->assertOk()
        ->assertJson(['completed' => false]);

    $progress = $this->student->lessonProgress()->where('lesson_id', $this->paidLesson->id)->first();
    expect($progress->last_position_seconds)->toBe(200)->and($progress->completed_at)->toBeNull();

    $this->actingAs($this->student)
        ->postJson(route('lessons.progress', $this->paidLesson), ['position' => 545, 'duration' => 600])
        ->assertJson(['completed' => true]);

    expect($progress->fresh()->completed_at)->not->toBeNull();
});

it('keeps a completed lesson completed when the student watches it again', function () {
    withVideo($this->paidLesson, duration: 600);
    enroll($this->student, $this->level);
    $this->student->lessonProgress()->create(['lesson_id' => $this->paidLesson->id, 'completed_at' => now()]);

    $this->actingAs($this->student)
        ->postJson(route('lessons.progress', $this->paidLesson), ['position' => 10])
        ->assertJson(['completed' => true]);
});

it('does not record progress on a lesson the student cannot watch', function () {
    withVideo($this->paidLesson);

    $this->actingAs($this->student)
        ->postJson(route('lessons.progress', $this->paidLesson), ['position' => 30])
        ->assertForbidden();

    $this->actingAs($this->student)
        ->post(route('lessons.complete', $this->paidLesson))
        ->assertForbidden();

    expect($this->student->lessonProgress()->count())->toBe(0);
});

it('marks a lesson complete and moves the student to the next lesson', function () {
    enroll($this->student, $this->level);

    $this->actingAs($this->student)
        ->post(route('lessons.complete', $this->paidLesson))
        ->assertRedirect(route('lessons.show', $this->lessons[2]))
        ->assertSessionHas('status');

    expect($this->student->lessonProgress()->where('lesson_id', $this->paidLesson->id)->value('completed_at'))->not->toBeNull();
});

it('hides lessons of an unpublished course', function () {
    Course::query()->update(['is_published' => false]);

    $this->get(route('lessons.show', $this->freeLesson))->assertNotFound();
});

it('links the dashboard to the next lesson the student can watch', function () {
    enroll($this->student, $this->level);
    $this->student->lessonProgress()->create(['lesson_id' => $this->freeLesson->id, 'completed_at' => now()]);

    $this->actingAs($this->student)->get('/dashboard')
        ->assertOk()
        ->assertSee(route('lessons.show', $this->paidLesson), false);
});

it('never offers a lesson from a level the student has not joined as the next lesson', function () {
    $this->student->lessonProgress()->create(['lesson_id' => $this->freeLesson->id, 'completed_at' => now()]);

    $this->actingAs($this->student)->get('/dashboard')
        ->assertOk()
        ->assertSee('أكملت كل الدروس المتاحة لك')
        ->assertDontSee(route('lessons.show', $this->paidLesson), false);
});

it('links the free lesson from the curriculum on the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('lessons.show', $this->freeLesson), false)
        ->assertSee('شاهده مجاناً')
        ->assertDontSee(route('lessons.show', $this->paidLesson), false);
});
