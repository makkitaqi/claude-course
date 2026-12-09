<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\PaymentGatewayException;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Services\Checkout;
use App\Services\MyFatoorah;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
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

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'الطلاب والمبيعات';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'طلب';

    protected static ?string $pluralModelLabel = 'الطلبات';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function gatewayLabel(?string $gateway): string
    {
        return match ($gateway) {
            MyFatoorah::GATEWAY => 'ماي فاتورة',
            'coupon' => 'كوبون كامل',
            default => '—',
        };
    }

    public static function vat(Order $order): float
    {
        $rate = (float) config('platform.vat_rate', 15);

        return round((float) $order->total * $rate / (100 + $rate), 2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'coupon']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('user.name')
                    ->label('الطالب')
                    ->description(fn (Order $record): ?HtmlString => $record->user?->phone ? new HtmlString('<span dir="ltr">'.e($record->user->phone).'</span>') : null)
                    ->searchable(['name', 'email', 'phone']),
                TextColumn::make('total')->label('المبلغ')->formatStateUsing(fn ($state): string => Money::format($state).' ر.س')->sortable(),
                TextColumn::make('coupon.code')->label('الكوبون')->placeholder('—'),
                TextColumn::make('status')->label('الحالة')->badge(),
                TextColumn::make('created_at')->label('التاريخ')->dateTime('j M، H:i')->sortable(),
                TextColumn::make('gateway')->label('الدفع')->formatStateUsing(fn (?string $state): string => self::gatewayLabel($state))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('paid_at')->label('دُفع')->dateTime('j M Y، H:i')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(OrderStatus::class),
            ])
            ->recordActions([
                self::recheckAction(),
                ViewAction::make(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('الطلب')
                ->columns(3)
                ->schema([
                    TextEntry::make('status')->label('الحالة')->badge(),
                    TextEntry::make('created_at')->label('أُنشئ')->dateTime('j M Y، H:i'),
                    TextEntry::make('paid_at')->label('دُفع')->dateTime('j M Y، H:i')->placeholder('—'),
                    TextEntry::make('items')->label('العنصر')->state(fn (Order $record): string => $record->items[0]['title'] ?? '—')->columnSpanFull(),
                    TextEntry::make('subtotal')->label('السعر')->formatStateUsing(fn ($state): string => Money::format($state).' ر.س'),
                    TextEntry::make('discount')->label('الخصم')->formatStateUsing(fn ($state): string => Money::format($state).' ر.س'),
                    TextEntry::make('coupon.code')->label('الكوبون')->placeholder('—'),
                    TextEntry::make('total')->label('الإجمالي')->formatStateUsing(fn ($state): string => Money::format($state).' ر.س')->weight('semibold'),
                    TextEntry::make('vat')->label('منها ضريبة القيمة المضافة')->state(fn (Order $record): string => Money::format(self::vat($record)).' ر.س'),
                    TextEntry::make('gateway')->label('طريقة الدفع')->formatStateUsing(fn (?string $state): string => self::gatewayLabel($state))->placeholder('—'),
                    TextEntry::make('gateway_ref')->label('رقم الفاتورة في ماي فاتورة')->placeholder('—')->copyable(),
                ]),
            Section::make('الطالب')
                ->columns(3)
                ->schema([
                    TextEntry::make('user.name')->label('الاسم'),
                    TextEntry::make('user.email')->label('البريد')->copyable(),
                    TextEntry::make('user.phone')->label('الجوال')->copyable(),
                ]),
        ]);
    }

    /**
     * إعادة التحقق من الدفع لدى ماي فاتورة (للطلبات المعلّقة).
     */
    public static function recheckAction(): Action
    {
        return Action::make('recheck')
            ->label('تحقق من الدفع')
            ->icon(Heroicon::ArrowPath)
            ->color('gray')
            ->visible(fn (Order $record): bool => $record->status === OrderStatus::Pending && $record->gateway === MyFatoorah::GATEWAY && filled($record->gateway_ref))
            ->action(function (Order $record, Checkout $checkout, MyFatoorah $gateway): void {
                try {
                    $status = $checkout->applyGatewayStatus($record, $gateway->paymentStatus($record->gateway_ref, 'InvoiceId'));
                } catch (PaymentGatewayException) {
                    Notification::make()->title('تعذّر الاتصال بماي فاتورة')->danger()->send();

                    return;
                }

                Notification::make()->title('حالة الطلب: '.$status->getLabel())->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
