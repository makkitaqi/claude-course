<?php

namespace App\Filament\Forms\Components;

use App\Models\Video;
use App\Services\CloudflareStream;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Throwable;

/**
 * حقل فيديو الدرس: يرفع الملف من المتصفح إلى Cloudflare Stream مباشرة مع شريط تقدم،
 * ويحفظ في الدرس معرّف سجل الفيديو فقط.
 */
class VideoUpload extends Field
{
    protected string $view = 'filament.forms.components.video-upload';

    protected function setUp(): void
    {
        parent::setUp();

        $this->rules(['nullable', 'integer', 'exists:videos,id']);

        $this->hintAction(
            Action::make('refreshVideoStatus')
                ->label('تحديث حالة الفيديو')
                ->icon(Heroicon::ArrowPath)
                ->visible(fn (?int $state): bool => filled($state))
                ->action(function (?int $state, CloudflareStream $stream): void {
                    $video = Video::find($state);

                    if (! $video) {
                        return;
                    }

                    try {
                        $stream->sync($video);
                    } catch (Throwable) {
                        Notification::make()->title('تعذّر الاتصال بـ Cloudflare')->danger()->send();

                        return;
                    }

                    Notification::make()
                        ->title('حالة الفيديو: '.$video->status->getLabel())
                        ->success()
                        ->send();
                }),
        );
    }

    public function getVideo(): ?Video
    {
        return filled($id = $this->getState()) ? Video::find($id) : null;
    }
}
