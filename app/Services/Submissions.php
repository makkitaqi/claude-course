<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\Exercise;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\ExerciseReviewed;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * تسليم التمارين ومراجعتها: يرسل الطالب نصاً أو ملفاً، فينبَّه المدير في اللوحة،
 * ثم يقبله المدير أو يطلب تعديله بملاحظات تصل الطالب بالبريد.
 */
class Submissions
{
    public function __construct(private readonly Certificates $certificates) {}

    public function latest(User $user, Exercise $exercise): ?Submission
    {
        return $user->submissions()->where('exercise_id', $exercise->id)->latest()->latest('id')->first();
    }

    /**
     * يُسمح بالتسليم أول مرة، أو بعد طلب التعديل.
     */
    public function canSubmit(User $user, Exercise $exercise): bool
    {
        $latest = $this->latest($user, $exercise);

        return $latest === null || $latest->status === SubmissionStatus::NeedsRevision;
    }

    public function submit(User $user, Exercise $exercise, ?string $content, ?UploadedFile $file = null): Submission
    {
        $path = null;

        if ($file) {
            $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
            $path = $file->storeAs("submissions/{$user->id}", now()->format('YmdHis')."-{$exercise->id}-{$name}.".strtolower($file->getClientOriginalExtension()), 'local');
        }

        $submission = $user->submissions()->create([
            'exercise_id' => $exercise->id,
            'content' => filled($content) ? trim($content) : null,
            'file_path' => $path,
            'status' => SubmissionStatus::Pending,
        ]);

        $this->notifyAdmins($submission);

        return $submission;
    }

    public function review(Submission $submission, User $reviewer, SubmissionStatus $status, ?string $feedback): void
    {
        $submission->update([
            'status' => $status,
            'feedback' => filled($feedback) ? trim($feedback) : null,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        $submission->user->notify(new ExerciseReviewed($submission));

        if ($status === SubmissionStatus::Approved && $course = $submission->exercise->module?->level?->course) {
            $this->certificates->issueIfEligible($submission->user, $course);
        }
    }

    /**
     * تنبيه في لوحة الإدارة لكل مدير عند وصول تسليم جديد.
     */
    private function notifyAdmins(Submission $submission): void
    {
        $admins = User::whereHas('roles', fn ($query) => $query->where('name', User::ROLE_ADMIN))->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::make()
            ->title('تسليم جديد بانتظار المراجعة')
            ->body("{$submission->user->name} · {$submission->exercise->title}")
            ->icon('heroicon-o-inbox-arrow-down')
            ->iconColor('warning')
            ->actions([
                Action::make('review')
                    ->label('راجِع التمرين')
                    ->url(SubmissionResource::getUrl('view', ['record' => $submission], panel: 'admin'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($admins);
    }
}
