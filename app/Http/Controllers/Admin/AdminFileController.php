<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Submission;
use App\Services\Certificates;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ملفات خاصة يفتحها المدير من اللوحة: ملفات التمارين، وملفات الشهادات.
 */
class AdminFileController extends Controller
{
    public function submission(Submission $submission): StreamedResponse
    {
        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path);
    }

    public function certificate(Certificate $certificate, Certificates $certificates): BinaryFileResponse
    {
        return response()->file($certificates->pdfFile($certificate), ['Content-Type' => 'application/pdf']);
    }
}
