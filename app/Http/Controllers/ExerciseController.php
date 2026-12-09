<?php

namespace App\Http\Controllers;

use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\Submission;
use App\Services\Submissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExerciseController extends Controller
{
    // أنواع الملفات المقبولة في التمارين وحدّ حجمها (10 ميجابايت)
    public const FILE_TYPES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'txt', 'png', 'jpg', 'jpeg', 'zip'];

    public const MAX_KB = 10240;

    public function __construct(private readonly Submissions $submissions) {}

    public function show(Request $request, Exercise $exercise): View|Response
    {
        $exercise->load('module.level.course');
        abort_unless($exercise->module?->level?->course?->is_published, 404);

        $user = $request->user();

        if (! $user->entitledLevelIds()->contains($exercise->module->level_id)) {
            return response()->view('lessons.locked', ['title' => $exercise->title], 403);
        }

        return view('exercises.show', [
            'exercise' => $exercise,
            'module' => $exercise->module,
            'level' => $exercise->module->level,
            'history' => $user->submissions()->where('exercise_id', $exercise->id)->latest()->latest('id')->get(),
            'canSubmit' => $this->submissions->canSubmit($user, $exercise),
            'lastLesson' => $exercise->module->lessons()->get()->last(),
        ]);
    }

    public function store(Request $request, Exercise $exercise): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->entitledLevelIds()->contains($exercise->module->level_id), 403);

        if (! $this->submissions->canSubmit($user, $exercise)) {
            return back()->withErrors(['submission' => 'تسليمك السابق ما زال قيد المراجعة.']);
        }

        $isFile = $exercise->type === ExerciseType::File;

        $data = $request->validate([
            'content' => [$isFile ? 'nullable' : 'required', 'string', 'min:'.($isFile ? 0 : 20), 'max:20000'],
            'file' => [$isFile ? 'required' : 'prohibited', 'file', 'mimes:'.implode(',', self::FILE_TYPES), 'max:'.self::MAX_KB],
        ], [
            'content.required' => 'اكتب إجابتك قبل الإرسال.',
            'content.min' => 'إجابتك قصيرة جداً. اكتب :min حرفاً على الأقل.',
            'file.required' => 'أرفق ملف التمرين.',
            'file.mimes' => 'نوع الملف غير مقبول.',
            'file.max' => 'حجم الملف أكبر من 10 ميجابايت.',
        ]);

        $this->submissions->submit($user, $exercise, $data['content'] ?? null, $request->file('file'));

        return redirect()->route('exercises.show', $exercise)->with('status', 'أُرسل تمرينك للمراجعة، وسيصلك بريد بملاحظات المدرب.');
    }

    /**
     * تنزيل الطالب ملف تسليمه.
     */
    public function file(Request $request, Submission $submission): StreamedResponse
    {
        abort_unless($submission->user_id === $request->user()->id && $submission->file_path, 404);

        return Storage::disk('local')->download($submission->file_path);
    }
}
