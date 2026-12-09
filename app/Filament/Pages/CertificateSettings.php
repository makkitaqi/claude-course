<?php

namespace App\Filament\Pages;

use App\Models\Certificate;
use App\Models\Setting;
use App\Services\Certificates;
use App\Services\Checkout;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * قالب الشهادة القابل للتعديل: العنوان والنص واسم الموقّع، مع معاينة قبل الحفظ.
 */
class CertificateSettings extends Page
{
    protected string $view = 'filament.pages.certificate-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'المتابعة';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'نص الشهادة';

    protected static ?string $title = 'نص الشهادة';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(Certificates $certificates): void
    {
        $this->form->fill($certificates->settings());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('نص الشهادة')
                    ->description('يظهر على شهادة إتمام الدورة. اكتب {course} حيث تريد اسم الدورة.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->label('العنوان')->required()->maxLength(60),
                        TextInput::make('intro')->label('السطر قبل اسم الطالب')->required()->maxLength(120),
                        Textarea::make('body')->label('النص بعد اسم الطالب')->rows(3)->required()->maxLength(400)->columnSpanFull(),
                        TextInput::make('signer_name')->label('اسم الموقّع')->helperText('اتركه فارغاً لإخفائه.')->maxLength(80),
                        TextInput::make('signer_title')->label('صفة الموقّع')->required()->maxLength(80),
                    ]),
            ]);
    }

    public function save(): void
    {
        Setting::write(Certificates::SETTINGS_KEY, $this->form->getState());

        Notification::make()
            ->title('حُفظ نص الشهادة')
            ->body('الشهادات الجديدة تصدر به. لتحديث الشهادات السابقة استخدم «إعادة توليد كل الشهادات».')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('معاينة')
                ->icon(Heroicon::Eye)
                ->color('gray')
                ->action(function (Certificates $certificates, Checkout $checkout): ?StreamedResponse {
                    $course = $checkout->course();

                    if (! $course) {
                        Notification::make()->title('لا توجد دورة منشورة للمعاينة')->warning()->send();

                        return null;
                    }

                    $pdf = $certificates->preview($course, $this->form->getRawState());

                    return response()->streamDownload(fn () => print ($pdf), 'certificate-preview.pdf', ['Content-Type' => 'application/pdf']);
                }),
            Action::make('regenerateAll')
                ->label('إعادة توليد كل الشهادات')
                ->icon(Heroicon::ArrowPath)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('يُعاد توليد ملفات كل الشهادات الصادرة بالنص المحفوظ حالياً، بأرقامها التسلسلية نفسها.')
                ->action(function (Certificates $certificates): void {
                    $count = 0;
                    Certificate::whereNotNull('course_id')->each(function (Certificate $certificate) use ($certificates, &$count): void {
                        $certificates->generatePdf($certificate);
                        $count++;
                    });

                    Notification::make()->title("أُعيد توليد {$count} شهادة")->success()->send();
                }),
        ];
    }
}
