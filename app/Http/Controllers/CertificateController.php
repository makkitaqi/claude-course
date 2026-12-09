<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\Certificates;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CertificateController extends Controller
{
    /**
     * تنزيل الطالب شهادته.
     */
    public function download(Request $request, Certificates $certificates): BinaryFileResponse
    {
        $certificate = Certificate::where('user_id', $request->user()->id)->whereNotNull('course_id')->firstOrFail();

        return response()->download($certificates->pdfFile($certificate), "dhakaa-certificate-{$certificate->serial}.pdf");
    }

    /**
     * صفحة التحقق العامة: يكتب الزائر الرقم التسلسلي.
     */
    public function lookup(Request $request): View|RedirectResponse
    {
        if (filled($serial = $request->query('serial'))) {
            return redirect()->route('certificates.verify', mb_strtoupper(trim($serial)));
        }

        return view('certificates.verify', ['certificate' => null, 'serial' => null]);
    }

    public function verify(string $serial): Response
    {
        $certificate = Certificate::with(['user', 'course'])->where('serial', mb_strtoupper($serial))->first();

        return response()->view('certificates.verify', ['certificate' => $certificate, 'serial' => $serial], $certificate ? 200 : 404);
    }
}
