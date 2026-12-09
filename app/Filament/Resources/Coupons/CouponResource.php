<?php

namespace App\Filament\Resources\Coupons;

use App\Enums\CouponType;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Models\Coupon;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'الطلاب والمبيعات';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'كوبون';

    protected static ?string $pluralModelLabel = 'الكوبونات';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')
                ->label('الرمز')
                ->helperText('بالإنجليزية أو الأرقام، ويُحفظ بأحرف كبيرة.')
                ->required()
                ->maxLength(50)
                ->regex('/^[A-Za-z0-9_-]+$/')
                ->unique(ignoreRecord: true)
                ->extraInputAttributes(['dir' => 'ltr', 'style' => 'text-transform: uppercase']),
            Select::make('type')
                ->label('نوع الخصم')
                ->options(CouponType::class)
                ->default(CouponType::Percent)
                ->required()
                ->live()
                ->native(false),
            TextInput::make('value')
                ->label('قيمة الخصم')
                ->numeric()
                ->minValue(0.01)
                ->maxValue(fn (Get $get): ?int => $get('type') === CouponType::Percent || $get('type') === CouponType::Percent->value ? 100 : null)
                ->suffix(fn (Get $get): string => $get('type') === CouponType::Fixed || $get('type') === CouponType::Fixed->value ? 'ر.س' : '٪')
                ->helperText('خصم 100٪ يفعّل الاشتراك مجاناً دون الدفع.')
                ->required(),
            TextInput::make('max_uses')
                ->label('عدد مرات الاستخدام')
                ->helperText('اتركه فارغاً لعدد غير محدود.')
                ->numeric()
                ->integer()
                ->minValue(1),
            DateTimePicker::make('expires_at')
                ->label('ينتهي في')
                ->helperText('اتركه فارغاً ليبقى صالحاً دائماً.')
                ->native(false)
                ->seconds(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('الرمز')->searchable()->copyable()->copyMessage('نُسخ الرمز')->fontFamily('mono'),
                TextColumn::make('value')
                    ->label('الخصم')
                    ->formatStateUsing(fn (Coupon $record): string => $record->type === CouponType::Percent
                        ? Money::format($record->value).'٪'
                        : Money::format($record->value).' ر.س'),
                TextColumn::make('used_count')
                    ->label('الاستخدام')
                    ->formatStateUsing(fn (Coupon $record): string => $record->max_uses ? "{$record->used_count} من {$record->max_uses}" : (string) $record->used_count),
                TextColumn::make('expires_at')->label('ينتهي')->dateTime('j M Y، H:i')->placeholder('بلا انتهاء'),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->state(fn (Coupon $record): string => $record->isUsable() ? 'صالح' : ($record->expires_at?->isPast() ? 'منتهٍ' : 'مستنفد'))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'صالح' ? 'success' : 'gray'),
            ])
            ->recordActions([
                EditAction::make(),
                // الكوبون المستخدم يبقى مرتبطاً بطلباته، فلا يُحذف
                DeleteAction::make()->visible(fn (Coupon $record): bool => $record->used_count === 0),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCoupons::route('/'),
        ];
    }
}
