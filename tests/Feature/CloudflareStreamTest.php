<?php

use App\Enums\VideoStatus;
use App\Models\Lesson;
use App\Models\Video;
use App\Services\CloudflareStream;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    fakeStreamConfig(['allowed_origins' => 'academy.example.test']);
    Http::preventStrayRequests();
});

it('starts a tus upload so the browser sends the file straight to Cloudflare', function () {
    Http::fake(['api.cloudflare.test/*' => Http::response('', 201, [
        'Location' => 'https://upload.videodelivery.test/tus/'.str_repeat('a', 32).'?tusv2=true',
        'stream-media-id' => str_repeat('b', 32),
    ])]);

    $upload = app(CloudflareStream::class)->createDirectUpload(5_000_000, 'مقدمة الدورة');

    expect($upload['uid'])->toBe(str_repeat('b', 32))
        ->and($upload['location'])->toStartWith('https://upload.videodelivery.test/tus/');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.cloudflare.test/client/v4/accounts/acc123/stream?direct_user=true'
        && $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer test-token')
        && $request->hasHeader('Tus-Resumable', '1.0.0')
        && $request->hasHeader('Upload-Length', '5000000')
        && str_contains($request->header('Upload-Metadata')[0], 'name '.base64_encode('مقدمة الدورة'))
        && str_contains($request->header('Upload-Metadata')[0], 'maxdurationseconds '.base64_encode('7200'))
        && str_contains($request->header('Upload-Metadata')[0], 'allowedorigins '.base64_encode('academy.example.test')));
});

it('reads the video id from the upload address when Cloudflare omits the header', function () {
    $uid = str_repeat('c', 32);
    Http::fake(['api.cloudflare.test/*' => Http::response('', 201, ['Location' => "https://upload.videodelivery.test/tus/{$uid}?tusv2=true"])]);

    expect(app(CloudflareStream::class)->createDirectUpload(10)['uid'])->toBe($uid);
});

it('fails clearly when Cloudflare refuses the upload', function () {
    Http::fake(['api.cloudflare.test/*' => Http::response(['success' => false], 403)]);

    app(CloudflareStream::class)->createDirectUpload(10);
})->throws(RuntimeException::class);

it('syncs the video status and copies its duration to the lesson', function (array $result, VideoStatus $expected) {
    $this->seed(CurriculumSeeder::class);
    $lesson = Lesson::first();
    $video = Video::create(['provider' => 'cloudflare', 'provider_video_id' => str_repeat('d', 32), 'status' => VideoStatus::Pending]);
    $lesson->update(['video_id' => $video->id]);

    Http::fake(['api.cloudflare.test/*' => Http::response(['success' => true, 'result' => $result])]);

    app(CloudflareStream::class)->sync($video);

    expect($video->fresh()->status)->toBe($expected);

    if ($expected === VideoStatus::Ready) {
        expect($video->fresh()->duration_seconds)->toBe(613)
            ->and($lesson->fresh()->duration_seconds)->toBe(613);
    }
})->with([
    'ready' => [['readyToStream' => true, 'duration' => 612.6, 'status' => ['state' => 'ready']], VideoStatus::Ready],
    'encoding' => [['readyToStream' => false, 'duration' => -1, 'status' => ['state' => 'inprogress']], VideoStatus::Processing],
    'waiting for upload' => [['readyToStream' => false, 'status' => ['state' => 'pendingupload']], VideoStatus::Pending],
    'error' => [['readyToStream' => false, 'status' => ['state' => 'error']], VideoStatus::Failed],
]);

it('builds a player address in the platform colour', function () {
    $video = new Video(['provider_video_id' => str_repeat('e', 32)]);

    expect(app(CloudflareStream::class)->playerUrl($video, ['startTime' => 90]))
        ->toStartWith('https://customer-abc123.cloudflarestream.com/'.str_repeat('e', 32).'/iframe?')
        ->toContain('primaryColor=%23c4511c')
        ->toContain('startTime=90');
});
