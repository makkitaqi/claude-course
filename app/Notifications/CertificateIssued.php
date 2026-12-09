<?php

namespace App\Notifications;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CertificateIssued extends Notification
{
    use Queueable;

    public function __construct(public readonly Certificate $certificate) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $course = $this->certificate->course?->title;

        return (new MailMessage)
            ->subject('صدرت شهادة إتمامك للدورة')
            ->greeting("مبارك يا {$notifiable->name}!")
            ->line("أكملت دروس دورة «{$course}» كلها، وقُبلت تمارينك جميعها، فصدرت شهادة إتمامك.")
            ->action('حمّل شهادتك', route('dashboard'))
            ->line("رقمها التسلسلي {$this->certificate->serial}، ويمكن لأي شخص التحقق منها عبر الرابط: {$this->certificate->verifyUrl()}");
    }
}
