<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CertificateIssued;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Throwable;

/**
 * شهادة إتمام الدورة: تصدر تلقائياً عند اكتمال المتطلبات، ويُولَّد ملف PDF عربي بخط المنصة،
 * وعليه رقم تسلسلي ورمز QR لصفحة التحقق العامة.
 */
class Certificates
{
    public const SETTINGS_KEY = 'certificate';

    public function __construct(private readonly CourseProgress $progress) {}

    /**
     * نص الشهادة القابل للتعديل من لوحة الإدارة. {course} يُستبدل باسم الدورة.
     *
     * @return array{title: string, intro: string, body: string, signer_name: string, signer_title: string}
     */
    public function settings(): array
    {
        return Setting::read(self::SETTINGS_KEY, [
            'title' => 'شهادة إتمام',
            'intro' => 'تشهد منصة ذكاء بأن',
            'body' => 'أتمّ بنجاح دورة «{course}» بمستوياتها كاملة، وطبّق مهاراتها في تمارين عملية راجعها فريق الدورة وقبلها.',
            'signer_name' => '',
            'signer_title' => 'مدرّب الدورة',
        ]);
    }

    public function issueIfEligible(User $user, Course $course): ?Certificate
    {
        if (Certificate::where('user_id', $user->id)->where('course_id', $course->id)->exists()) {
            return null;
        }

        if (! $this->progress->for($user, $course)['complete']) {
            return null;
        }

        $certificate = DB::transaction(fn () => Certificate::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['serial' => $this->newSerial(), 'issued_at' => now()],
        ));

        if (! $certificate->wasRecentlyCreated) {
            return null;
        }

        try {
            $this->generatePdf($certificate);
        } catch (Throwable $e) {
            // تبقى الشهادة صادرة، ويُعاد توليد الملف عند أول تنزيل
            Log::error('Could not generate certificate PDF.', ['certificate' => $certificate->id, 'error' => $e->getMessage()]);
        }

        $user->notify(new CertificateIssued($certificate));

        return $certificate;
    }

    /**
     * يولّد ملف الشهادة (أو يعيد توليده بعد تعديل النص أو اسم الطالب).
     */
    public function generatePdf(Certificate $certificate): string
    {
        $path = "certificates/{$certificate->serial}.pdf";
        Storage::disk('local')->put($path, $this->render($certificate));
        $certificate->update(['pdf_path' => $path]);

        return $path;
    }

    /**
     * معاينة الشهادة باسم تجريبي ونص لم يُحفظ بعد.
     *
     * @param  array<string, string>  $settings
     */
    public function preview(Course $course, array $settings): string
    {
        $certificate = new Certificate(['serial' => 'DHK-'.now()->format('Y').'-PREVIEW1', 'issued_at' => now()]);
        $certificate->setRelation('user', new User(['name' => 'اسم الطالب']));
        $certificate->setRelation('course', $course);

        return $this->render($certificate, array_merge($this->settings(), array_filter($settings)));
    }

    /**
     * @param  array<string, string>|null  $settings
     */
    private function render(Certificate $certificate, ?array $settings = null): string
    {
        $certificate->loadMissing('user', 'course');
        $settings ??= $this->settings();

        $html = view('certificates.pdf', [
            'certificate' => $certificate,
            'settings' => $settings,
            'body' => str_replace('{course}', $certificate->course->title, $settings['body']),
            'logo' => resource_path('brand/dhakaa-lockup.png'),
        ])->render();

        $pdf = $this->mpdf();
        $pdf->SetTitle($settings['title'].' - '.$certificate->user->name);
        $pdf->WriteHTML($html);

        return $pdf->Output('', 'S');
    }

    /**
     * مسار الملف على القرص، مع توليده إن لم يوجد.
     */
    public function pdfFile(Certificate $certificate): string
    {
        if (! $certificate->pdf_path || ! Storage::disk('local')->exists($certificate->pdf_path)) {
            $this->generatePdf($certificate);
        }

        return Storage::disk('local')->path($certificate->pdf_path);
    }

    private function mpdf(): Mpdf
    {
        $tempDir = storage_path('framework/mpdf');
        File::ensureDirectoryExists($tempDir);

        $fontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 11,
            'margin_right' => 11,
            'margin_top' => 11,
            'margin_bottom' => 11,
            'tempDir' => $tempDir,
            'fontDir' => array_merge($fontDirs, [resource_path('fonts')]),
            // تشكيل الحروف العربية فقط (0x80)؛ تطبيقه على اللاتينية يفسد بعض حروفها في mPDF
            'fontdata' => $fontData + ['alexandria' => ['R' => 'Alexandria-Regular.ttf', 'B' => 'Alexandria-SemiBold.ttf', 'useOTL' => 0x80]],
            'default_font' => 'alexandria',
            'directionality' => 'rtl',
            'autoLangToFont' => false,
        ]);
    }

    private function newSerial(): string
    {
        // بلا حروف ملتبسة (0/O و1/I)
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $random = '';
            for ($i = 0; $i < 8; $i++) {
                $random .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $serial = 'DHK-'.now()->format('Y').'-'.$random;
        } while (Certificate::where('serial', $serial)->exists());

        return $serial;
    }
}
