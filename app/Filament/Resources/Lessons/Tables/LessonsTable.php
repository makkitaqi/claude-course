<?php

namespace App\Filament\Resources\Lessons\Tables;

use App\Enums\VideoStatus;
use App\Models\Level;
use App\Models\Module;
use App\Models\Video;
use App\Services\CloudflareStream;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class LessonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // ترتيب المنهج: المستوى ثم الوحدة ثم الدرس
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['module.level', 'video'])
                ->orderBy(Level::select('levels.position')
                    ->join('modules', 'modules.level_id', '=', 'levels.id')
                    ->whereColumn('modules.id', 'lessons.module_id'))
                ->orderBy(Module::select('position')->whereColumn('modules.id', 'lessons.module_id'))
                ->orderBy('position'))
            ->defaultGroup(
                Group::make('module_id')
                    ->label('الوحدة')
                    ->getTitleFromRecordUsing(fn ($record): string => "{$record->module?->level?->title} ← {$record->module?->title}")
                    ->orderQueryUsing(fn (Builder $query) => $query)
                    ->collapsible(),
            )
            ->groupingSettingsHidden()
            ->columns([
                TextColumn::make('position')->label('#'),
                TextColumn::make('title')->label('الدرس')->searchable(),
                IconColumn::make('is_free_preview')->label('تعريفي مجاني')->boolean()->falseIcon(Heroicon::Minus)->falseColor('gray'),
                TextColumn::make('video.status')
                    ->label('الفيديو')
                    ->badge()
                    ->placeholder('لم يُرفع بعد'),
            ])
            ->filters([
                SelectFilter::make('level')
                    ->label('المستوى')
                    ->options(fn () => Level::query()->orderBy('position')->pluck('title', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $levelId) => $q->whereHas('module', fn (Builder $m) => $m->where('level_id', $levelId)),
                    )),
                SelectFilter::make('module')->label('الوحدة')->relationship('module', 'title'),
                TernaryFilter::make('is_free_preview')->label('تعريفي مجاني'),
                TrashedFilter::make(),
            ])
            ->headerActions([
                Action::make('refreshVideos')
                    ->label('تحديث حالة الفيديوهات')
                    ->icon(Heroicon::ArrowPath)
                    ->color('gray')
                    ->visible(fn (CloudflareStream $stream): bool => $stream->isConfigured())
                    ->action(function (CloudflareStream $stream): void {
                        $videos = Video::whereIn('status', [VideoStatus::Pending, VideoStatus::Processing])->get();
                        $failed = $videos->reject(function (Video $video) use ($stream): bool {
                            try {
                                $stream->sync($video);

                                return true;
                            } catch (Throwable) {
                                return false;
                            }
                        })->count();

                        Notification::make()
                            ->title($failed ? 'تعذّر تحديث بعض الفيديوهات' : 'حُدّثت حالة الفيديوهات')
                            ->status($failed ? 'warning' : 'success')
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
