<?php

namespace App\Filament\Resources\Students;

use App\Enums\EntitlementSource;
use App\Enums\UserStatus;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Models\User;
use App\Services\Checkout;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * الطلاب: البحث والتواصل، ومنح الوصول للدورة أو سحبه يدوياً (تحويل بنكي، عقود الشركات)، وإيقاف الحساب.
 */
class StudentResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'students';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'الطلاب والمبيعات';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'طالب';

    protected static ?string $pluralModelLabel = 'الطلاب';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return User::students()->withCount(['entitlements as active_entitlements_count' => fn (Builder $q) => $q->active()]);
    }

    /**
     * حالة الاشتراك: كامل، أو جزئي (حق في بعض المستويات)، أو بلا اشتراك.
     */
    public static function subscription(User $user): string
    {
        $levels = app(Checkout::class)->course()?->levels()->count() ?? 0;
        $owned = (int) ($user->active_entitlements_count ?? $user->entitlements()->active()->count());

        return match (true) {
            $levels > 0 && $owned >= $levels => 'مشترك',
            $owned > 0 => 'اشتراك جزئي',
            default => 'غير مشترك',
        };
    }

    public static function whatsappUrl(?string $phone): ?string
    {
        return $phone ? 'https://wa.me/'.ltrim($phone, '+') : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('الطالب')->description(fn (User $record): string => $record->email)->searchable(['name', 'email']),
                TextColumn::make('phone')
                    ->label('الجوال')
                    ->searchable()
                    ->icon(Heroicon::ChatBubbleLeftRight)
                    ->iconColor('success')
                    ->url(fn (User $record): ?string => self::whatsappUrl($record->phone))
                    ->openUrlInNewTab()
                    ->tooltip('محادثة واتساب')
                    ->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('subscription')
                    ->label('الاشتراك')
                    ->state(fn (User $record): string => self::subscription($record))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'مشترك' => 'success',
                        'اشتراك جزئي' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('status')->label('الحساب')->badge(),
                TextColumn::make('created_at')->label('سجّل')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('subscribed')
                    ->label('الاشتراك')
                    ->trueLabel('المشتركون')
                    ->falseLabel('غير المشتركين')
                    ->queries(
                        true: fn (Builder $q) => $q->whereHas('entitlements', fn (Builder $e) => $e->active()),
                        false: fn (Builder $q) => $q->whereDoesntHave('entitlements', fn (Builder $e) => $e->active()),
                    ),
                SelectFilter::make('status')->label('الحساب')->options(UserStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    Action::make('grantAccess')
                        ->label('منح الوصول للدورة')
                        ->icon(Heroicon::LockOpen)
                        ->color('success')
                        ->visible(fn (User $record): bool => self::subscription($record) !== 'مشترك')
                        ->requiresConfirmation()
                        ->modalDescription('يفتح للطالب كل مستويات الدورة دون دفع، مثل الدفع بتحويل بنكي أو ضمن عقد شركة.')
                        ->action(function (User $record, Checkout $checkout): void {
                            $course = $checkout->course();
                            if (! $course) {
                                Notification::make()->title('لا توجد دورة منشورة')->danger()->send();

                                return;
                            }
                            $checkout->grantCourse($record, $course, EntitlementSource::Manual);
                            Notification::make()->title("فُتحت الدورة لـ {$record->name}")->success()->send();
                        }),
                    Action::make('revokeAccess')
                        ->label('سحب الوصول')
                        ->icon(Heroicon::LockClosed)
                        ->color('danger')
                        ->visible(fn (User $record): bool => self::subscription($record) !== 'غير مشترك')
                        ->requiresConfirmation()
                        ->modalHeading(fn (User $record): string => "سحب وصول {$record->name} للدورة؟")
                        ->modalDescription('لن يستطيع مشاهدة الدروس المدفوعة بعد الآن. استرداد المبلغ، إن وُجد، يتم من بوابة ماي فاتورة.')
                        ->modalSubmitActionLabel('اسحب الوصول')
                        ->action(function (User $record, Checkout $checkout): void {
                            if ($course = $checkout->course()) {
                                $checkout->revokeCourse($record, $course);
                            }
                            Notification::make()->title('سُحب الوصول')->success()->send();
                        }),
                    Action::make('suspend')
                        ->label('إيقاف الحساب')
                        ->icon(Heroicon::NoSymbol)
                        ->color('danger')
                        ->visible(fn (User $record): bool => $record->status === UserStatus::Active)
                        ->requiresConfirmation()
                        ->modalHeading(fn (User $record): string => "إيقاف حساب {$record->name}؟")
                        ->modalDescription('يُسجَّل خروجه فوراً ولا يستطيع الدخول حتى تعيد تفعيله.')
                        ->modalSubmitActionLabel('أوقف الحساب')
                        ->action(fn (User $record) => $record->update(['status' => UserStatus::Blocked])),
                    Action::make('activate')
                        ->label('إعادة تفعيل الحساب')
                        ->icon(Heroicon::CheckCircle)
                        ->color('success')
                        ->visible(fn (User $record): bool => $record->status === UserStatus::Blocked)
                        ->action(fn (User $record) => $record->update(['status' => UserStatus::Active])),
                ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('name')->label('الاسم'),
            TextEntry::make('subscription')->label('الاشتراك')->state(fn (User $record): string => self::subscription($record))->badge(),
            TextEntry::make('email')->label('البريد')->copyable(),
            TextEntry::make('phone')->label('الجوال')->copyable()->url(fn (User $record): ?string => self::whatsappUrl($record->phone))->openUrlInNewTab(),
            TextEntry::make('completed_lessons')->label('الدروس المكتملة')->state(fn (User $record): int => $record->lessonProgress()->whereNotNull('completed_at')->count()),
            TextEntry::make('paid_orders')->label('الطلبات المدفوعة')->state(fn (User $record): int => $record->orders()->where('status', 'paid')->count()),
            TextEntry::make('status')->label('الحساب')->badge(),
            TextEntry::make('created_at')->label('سجّل في')->dateTime('j M Y'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
        ];
    }
}
