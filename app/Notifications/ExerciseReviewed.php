<?php

namespace App\Notifications;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExerciseReviewed extends Notification
{
    use Queueable;

    public function __construct(public readonly Submission $submission) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $exercise = $this->submission->exercise;
        $approved = $this->submission->status === SubmissionStatus::Approved;

        $mail = (new MailMessage)
            ->subject($approved ? "قُبل تمرينك: {$exercise->title}" : "تمرينك يحتاج تعديلاً: {$exercise->title}")
            ->greeting("مرحباً {$notifiable->name}")
            ->line($approved
                ? "راجع فريق الدورة تمرينك «{$exercise->title}» وقبله. أحسنت!"
                : "راجع فريق الدورة تمرينك «{$exercise->title}»، ويحتاج تعديلاً قبل قبوله.");

        if (filled($this->submission->feedback)) {
            $mail->line('ملاحظات المدرب:')->line($this->submission->feedback);
        }

        return $mail->action($approved ? 'اعرض التمرين' : 'عدّل تمرينك وأرسله', route('exercises.show', $exercise));
    }
}
