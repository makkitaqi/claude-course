<?php

namespace App\Services;

use App\Enums\VideoStatus;
use App\Models\Video;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * التعامل مع Cloudflare Stream: بدء رفع الفيديو من متصفح المدير، ومتابعة حالة معالجته،
 * وبناء رابط المشغّل. مشغّل Stream لا يعرض زر تنزيل، وروابط MP4 لا تُفعَّل.
 */
class CloudflareStream
{
    public const PROVIDER = 'cloudflare';

    public function isConfigured(): bool
    {
        return filled($this->config('account_id')) && filled($this->config('api_token'));
    }

    /**
     * يطلب رابط رفع لمرة واحدة ببروتوكول tus، فيرفع المتصفح الملف مباشرة إلى Cloudflare
     * دون أن يمر بالخادم أو يرى مفتاح API.
     *
     * @return array{location: string, uid: string}
     */
    public function createDirectUpload(int $length, ?string $name = null): array
    {
        $metadata = collect([
            'name' => $name,
            'maxdurationseconds' => (string) $this->config('max_duration_seconds', 7200),
            'allowedorigins' => $this->allowedOrigins(),
        ])
            ->filter(fn (?string $value): bool => filled($value))
            ->map(fn (string $value, string $key): string => $key.' '.base64_encode($value))
            ->implode(',');

        $response = $this->client()
            ->withHeaders([
                'Tus-Resumable' => '1.0.0',
                'Upload-Length' => (string) $length,
                'Upload-Metadata' => $metadata,
            ])
            ->send('POST', $this->accountUrl('stream?direct_user=true'));

        $location = $response->header('Location');

        if (! $response->successful() || blank($location)) {
            throw new RuntimeException('Cloudflare Stream refused the upload ('.$response->status().'): '.$response->body());
        }

        $uid = $response->header('stream-media-id') ?: $this->uidFromLocation($location);

        if (blank($uid)) {
            throw new RuntimeException('Cloudflare Stream did not return a video id.');
        }

        return ['location' => $location, 'uid' => $uid];
    }

    /**
     * يقرأ حالة الفيديو ومدته من Cloudflare ويحفظهما، وينسخ المدة إلى الدروس المرتبطة به.
     */
    public function sync(Video $video, int $timeout = 20): Video
    {
        $result = $this->client($timeout)
            ->get($this->accountUrl('stream/'.rawurlencode($video->provider_video_id)))
            ->throw()
            ->json('result', []);

        $duration = (float) ($result['duration'] ?? 0);

        $video->update([
            'status' => $this->statusFrom($result),
            'duration_seconds' => $duration > 0 ? (int) round($duration) : $video->duration_seconds,
        ]);

        if ($video->duration_seconds) {
            $video->lessons()->update(['duration_seconds' => $video->duration_seconds]);
        }

        return $video;
    }

    /**
     * يحدّث فيديو لم يجهز بعد، مرة كل نصف دقيقة على الأكثر، ولا يوقف الصفحة إن تعذّر الاتصال.
     */
    public function refreshIfProcessing(?Video $video): void
    {
        if (! $video || in_array($video->status, [VideoStatus::Ready, VideoStatus::Failed], true) || ! $this->isConfigured()) {
            return;
        }

        if (! Cache::add("video-sync:{$video->id}", true, 30)) {
            return;
        }

        try {
            // مهلة قصيرة حتى لا تتأخر صفحة الطالب إن أبطأت Cloudflare
            $this->sync($video, timeout: 5);
        } catch (Throwable $e) {
            Log::warning('Could not refresh Cloudflare Stream video status.', ['video' => $video->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * رابط مشغّل Stream داخل iframe، بلون المنصة.
     *
     * @param  array<string, scalar>  $options
     */
    public function playerUrl(Video $video, array $options = []): string
    {
        $query = http_build_query(array_merge([
            'primaryColor' => '#c4511c',
            'letterboxColor' => 'transparent',
            'preload' => 'metadata',
        ], $options));

        return sprintf(
            'https://customer-%s.cloudflarestream.com/%s/iframe?%s',
            $this->config('customer_code'),
            rawurlencode($video->provider_video_id),
            $query,
        );
    }

    private function statusFrom(array $result): VideoStatus
    {
        return match (true) {
            (bool) ($result['readyToStream'] ?? false) => VideoStatus::Ready,
            ($result['status']['state'] ?? null) === 'error' => VideoStatus::Failed,
            ($result['status']['state'] ?? null) === 'pendingupload' => VideoStatus::Pending,
            default => VideoStatus::Processing,
        };
    }

    private function uidFromLocation(string $location): ?string
    {
        $segment = basename((string) parse_url($location, PHP_URL_PATH));

        return preg_match('/^[a-f0-9]{32}$/i', $segment) ? $segment : null;
    }

    private function allowedOrigins(): ?string
    {
        $origins = collect(explode(',', (string) $this->config('allowed_origins')))
            ->map(fn (string $origin): string => trim($origin))
            ->filter();

        return $origins->isEmpty() ? null : $origins->implode(',');
    }

    private function client(int $timeout = 20): PendingRequest
    {
        return Http::withToken((string) $this->config('api_token'))
            ->acceptJson()
            ->timeout($timeout);
    }

    private function accountUrl(string $path): string
    {
        return rtrim((string) $this->config('api_url'), '/').'/accounts/'.$this->config('account_id').'/'.$path;
    }

    private function config(string $key, mixed $default = null): mixed
    {
        return config("services.cloudflare_stream.{$key}", $default);
    }
}
