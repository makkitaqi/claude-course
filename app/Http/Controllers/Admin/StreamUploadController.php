<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VideoStatus;
use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Services\CloudflareStream;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * بداية رفع tus من لوحة الإدارة: يطلب الخادم من Cloudflare رابط رفع لمرة واحدة،
 * وينشئ سجل الفيديو، ثم يكمل المتصفح الرفع إلى Cloudflare مباشرة.
 */
class StreamUploadController extends Controller
{
    // أقصى حجم يقبله Cloudflare Stream لملف واحد
    private const MAX_BYTES = 30 * 1024 * 1024 * 1024;

    public function __invoke(Request $request, CloudflareStream $stream): Response
    {
        if (! $stream->isConfigured()) {
            return response('لم تُضبط مفاتيح Cloudflare Stream في ملف .env بعد.', 503);
        }

        $length = filter_var($request->header('Upload-Length'), FILTER_VALIDATE_INT);

        if ($length === false || $length < 1 || $length > self::MAX_BYTES) {
            return response('حجم الملف غير صالح.', 422);
        }

        try {
            $upload = $stream->createDirectUpload($length, $this->fileName($request->header('Upload-Metadata')));
        } catch (Throwable $e) {
            Log::error('Cloudflare Stream upload could not start.', ['error' => $e->getMessage()]);

            return response('تعذّر بدء الرفع إلى Cloudflare. تحقق من المفاتيح ثم أعد المحاولة.', 502);
        }

        $video = Video::create([
            'provider' => CloudflareStream::PROVIDER,
            'provider_video_id' => $upload['uid'],
            'status' => VideoStatus::Pending,
        ]);

        return response('', 201, [
            'Location' => $upload['location'],
            'Tus-Resumable' => '1.0.0',
            'X-Video-Id' => (string) $video->id,
            'Access-Control-Expose-Headers' => 'Location, X-Video-Id',
        ]);
    }

    /**
     * يقرأ اسم الملف من ترويسة Upload-Metadata التي يرسلها عميل tus (مفتاح ثم قيمة بترميز base64).
     */
    private function fileName(?string $metadata): ?string
    {
        foreach (explode(',', (string) $metadata) as $pair) {
            [$key, $value] = array_pad(explode(' ', trim($pair), 2), 2, null);

            if (in_array($key, ['filename', 'name'], true) && $value !== null) {
                $name = base64_decode($value, true);

                return $name === false ? null : mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 200);
            }
        }

        return null;
    }
}
