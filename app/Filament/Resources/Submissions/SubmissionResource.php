<?php

namespace App\Filament\Resources\Submissions;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\Submissions\Pages\ListSubmissions;
use App\Filament\Resources\Submissions\Pages\ViewSubmission;
use App\Models\Submission;
use App\Services\Submissions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * مراجعة التمارين: قائمة التسليمات (المعلّقة أولاً)، وقبولها أو طلب تعديلها بملاحظات تصل الطالب بالبريد.
 */
class SubmissionResource extends Resource
{
    protected static ?string $model = Submission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'المتابعة';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'تسليم';

    protected static ?string $pluralModelLabel = 'مراجعة التمارين';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Submission::where('status', SubmissionStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'بانتظار المراجعة';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'exercise.module.level']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('الطالب')
                    ->description(fn (Submission $record): ?HtmlString => $record->user?->phone ? new HtmlString('<span dir="ltr">'.e($record->user->phone).'</span>') : null)
                    ->searchable(),
                TextColumn::make('exercise.title')
                    ->label('التمرين')
                    ->description(fn (Submission $record): string => (string) $record->exercise?->module?->title)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('status')->label('الحالة')->badge(),
                TextColumn::make('created_at')->label('أُرسل')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(SubmissionStatus::class)->default(SubmissionStatus::Pending->value),
            ])
            ->recordActions([
                ViewAction::make()->label('راجِع'),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('التسليم')
                ->columns(3)
                ->schema([
                    TextEntry::make('user.name')->label('الطالب'),
                    TextEntry::make('user.phone')
                        ->label('الجوال')
                        ->url(fn (Submission $record): ?string => $record->user?->phone ? 'https://wa.me/'.ltrim($record->user->phone, '+') : null)
                        ->openUrlInNewTab()
                        ->extraAttributes(['dir' => 'ltr']),
                    TextEntry::make('status')->label('الحالة')->badge(),
                    TextEntry::make('created_at')->label('أُرسل')->dateTime('j M Y، H:i'),
                    TextEntry::make('file')
                        ->label('الملف')
                        ->state(fn (Submission $record): ?string => $record->file_path ? 'تنزيل الملف' : null)
                        ->url(fn (Submission $record): ?string => $record->file_path ? route('filament.admin.submissions.file', $record) : null)
                        ->openUrlInNewTab()
                        ->icon(Heroicon::ArrowDownTray)
                        ->placeholder('بلا ملف'),
                    TextEntry::make('content')
                        ->label('الإجابة')
                        ->placeholder('—')
                        ->formatStateUsing(fn (?string $state): HtmlString => self::multiline($state))
                        ->columnSpanFull(),
                ]),
            Section::make('التمرين')
                ->collapsible()
                ->schema([
                    TextEntry::make('exercise.title')->label('العنوان'),
                    TextEntry::make('exercise.instructions')->label('المطلوب')->formatStateUsing(fn (?string $state): HtmlString => self::multiline($state))->placeholder('—'),
                ]),
            Section::make('المراجعة')
                ->visible(fn (Submission $record): bool => $record->reviewed_at !== null)
                ->columns(2)
                ->schema([
                    TextEntry::make('feedback')->label('ملاحظاتك')->placeholder('—')->formatStateUsing(fn (?string $state): HtmlString => self::multiline($state))->columnSpanFull(),
                    TextEntry::make('reviewer.name')->label('المراجع'),
                    TextEntry::make('reviewed_at')->label('رُوجع')->dateTime('j M Y، H:i'),
                ]),
        ]);
    }

    /**
     * نص متعدد الأسطر بأمان (يُهرَّب ثم تُحوَّل الأسطر).
     */
    private static function multiline(?string $text): HtmlString
    {
        return new HtmlString(nl2br(e((string) $text)));
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label('قبول التمرين')
            ->icon(Heroicon::CheckCircle)
            ->color('success')
            ->visible(fn (Submission $record): bool => $record->status === SubmissionStatus::Pending)
            ->modalHeading('قبول التمرين')
            ->modalDescription('تصل الطالب رسالة بالبريد بقبول تمرينه وملاحظاتك إن كتبتها.')
            ->schema([
                Textarea::make('feedback')->label('ملاحظات للطالب (اختيارية)')->rows(4)->maxLength(5000),
            ])
            ->modalSubmitActionLabel('اقبل التمرين')
            ->action(function (array $data, Submission $record, Submissions $submissions): void {
                $submissions->review($record, Filament::auth()->user(), SubmissionStatus::Approved, $data['feedback'] ?? null);
                Notification::make()->title('قُبل التمرين وأُبلغ الطالب')->success()->send();
            });
    }

    public static function requestRevisionAction(): Action
    {
        return Action::make('requestRevision')
            ->label('طلب تعديل')
            ->icon(Heroicon::ArrowUturnRight)
            ->color('warning')
            ->visible(fn (Submission $record): bool => $record->status === SubmissionStatus::Pending)
            ->modalHeading('طلب تعديل التمرين')
            ->modalDescription('يعدّل الطالب تمرينه ويرسله من جديد.')
            ->schema([
                Textarea::make('feedback')->label('ما الذي يحتاج تعديلاً؟')->rows(5)->required()->maxLength(5000),
            ])
            ->modalSubmitActionLabel('أرسل الملاحظات')
            ->action(function (array $data, Submission $record, Submissions $submissions): void {
                $submissions->review($record, Filament::auth()->user(), SubmissionStatus::NeedsRevision, $data['feedback']);
                Notification::make()->title('أُرسلت ملاحظاتك للطالب')->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubmissions::route('/'),
            'view' => ViewSubmission::route('/{record}'),
        ];
    }
}
