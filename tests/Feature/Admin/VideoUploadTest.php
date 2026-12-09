<?php

use App\Enums\VideoStatus;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Lessons\Pages\ListLessons;
use App\Models\Lesson;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\CurriculumSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    fakeStreamConfig();
    Http::preventStrayRequests();
    Filament::setCurrentPanel('admin');
    $this->admin = User::factory()->admin()->create();
});

it('starts an upload for the admin and records the video', function () {
    $uid = str_repeat('a', 32);
    Http::fake(['api.cloudflare.test/*' => Http::response('', 201, [
        'Location' => "https://upload.videodelivery.test/tus/{$uid}?tusv2=true",
        'stream-media-id' => $uid,
    ])]);

    $response = $this->actingAs($this->admin, 'admin')
        ->withHeaders([
            'Tus-Resumable' => '1.0.0',
            'Upload-Length' => '734003200',
            'Upload-Metadata' => 'filename '.base64_encode('الدرس الأول.mp4').',filetype '.base64_encode('video/mp4'),
        ])
        ->post('/admin/stream-uploads');

    $video = Video::firstWhere('provider_video_id', $uid);

    $response->assertCreated()
        ->assertHeader('Location', "https://upload.videodelivery.test/tus/{$uid}?tusv2=true")
        ->assertHeader('X-Video-Id', (string) $video->id);

    expect($video->provider)->toBe('cloudflare')
        ->and($video->status)->toBe(VideoStatus::Pending);

    Http::assertSent(fn (Request $request) => $request->hasHeader('Upload-Length', '734003200')
        && str_contains($request->header('Upload-Metadata')[0], 'name '.base64_encode('الدرس الأول')));
});

it('refuses uploads from students and visitors', function () {
    Http::fake();

    $this->withHeaders(['Upload-Length' => '100'])->post('/admin/stream-uploads')->assertRedirect();

    $student = User::factory()->student()->create();
    $this->actingAs($student)->withHeaders(['Upload-Length' => '100'])->post('/admin/stream-uploads')->assertRedirect();

    Http::assertNothingSent();
    expect(Video::count())->toBe(0);
});

it('rejects an empty or oversized file', function (string $length) {
    Http::fake();

    $this->actingAs($this->admin, 'admin')
        ->withHeaders(['Upload-Length' => $length])
        ->post('/admin/stream-uploads')
        ->assertUnprocessable();

    Http::assertNothingSent();
})->with(['0', '-5', 'abc', (string) (31 * 1024 ** 3)]);

it('explains when the Cloudflare keys are missing', function () {
    fakeStreamConfig(['account_id' => null, 'api_token' => null]);

    $this->actingAs($this->admin, 'admin')
        ->withHeaders(['Upload-Length' => '100'])
        ->post('/admin/stream-uploads')
        ->assertStatus(503)
        ->assertSee('لم تُضبط مفاتيح Cloudflare Stream');
});

it('shows the upload field on the lesson form', function () {
    $lesson = Lesson::first();

    $this->actingAs($this->admin, 'admin')
        ->get("/admin/lessons/{$lesson->id}/edit")
        ->assertOk()
        ->assertSee('رفع فيديو الدرس')
        ->assertSee('stream-uploads', false);

    fakeStreamConfig(['api_token' => null]);

    $this->actingAs($this->admin, 'admin')
        ->get("/admin/lessons/{$lesson->id}/edit")
        ->assertSee('أضف مفاتيح Cloudflare Stream');
});

it('links an uploaded video to the lesson when the admin saves', function () {
    $this->actingAs($this->admin, 'admin');
    $lesson = Lesson::first();
    $video = Video::create(['provider' => 'cloudflare', 'provider_video_id' => str_repeat('f', 32), 'status' => VideoStatus::Pending]);

    Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
        ->fillForm(['video_id' => $video->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($lesson->fresh()->video_id)->toBe($video->id);
});

it('refreshes the status of videos still processing from the lessons table', function () {
    $this->actingAs($this->admin, 'admin');
    $video = Video::create(['provider' => 'cloudflare', 'provider_video_id' => str_repeat('1', 32), 'status' => VideoStatus::Processing]);
    Lesson::first()->update(['video_id' => $video->id]);
    Http::fake(['api.cloudflare.test/*' => Http::response(['result' => ['readyToStream' => true, 'duration' => 300]])]);

    Livewire::test(ListLessons::class)
        ->callAction(TestAction::make('refreshVideos')->table())
        ->assertNotified('حُدّثت حالة الفيديوهات');

    expect($video->fresh()->status)->toBe(VideoStatus::Ready);
});
