<?php

namespace App\Filament\Resources\Certificates;

use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Models\Certificate;
use App\Services\Certificates;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * الشهادات الصادرة: تنزيلها، وإعادة توليدها بعد تعديل النص أو اسم الطالب، وصفحة التحقق.
 */
class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'المتابعة';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'شهادة';

    protected static ?string $pluralModelLabel = 'الشهادات';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotNull('course_id')->with('user');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('الطالب')->description(fn (Certificate $record): ?string => $record->user?->email)->searchable(),
                TextColumn::make('serial')->label('الرقم التسلسلي')->searchable()->copyable()->copyMessage('نُسخ الرقم')->fontFamily('mono'),
                TextColumn::make('issued_at')->label('صدرت')->dateTime('j M Y')->sortable(),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('الملف')
                    ->icon(Heroicon::ArrowDownTray)
                    ->url(fn (Certificate $record): string => route('filament.admin.certificates.pdf', $record))
                    ->openUrlInNewTab(),
                Action::make('reissue')
                    ->label('إعادة إصدار')
                    ->icon(Heroicon::ArrowPath)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('يُعاد توليد الملف بالنص الحالي للشهادة واسم الطالب الحالي، بالرقم التسلسلي نفسه.')
                    ->action(function (Certificate $record, Certificates $certificates): void {
                        $certificates->generatePdf($record);
                        Notification::make()->title('أُعيد إصدار الشهادة')->success()->send();
                    }),
                Action::make('verify')
                    ->label('صفحة التحقق')
                    ->icon(Heroicon::ShieldCheck)
                    ->color('gray')
                    ->url(fn (Certificate $record): string => $record->verifyUrl())
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificates::route('/'),
        ];
    }
}
