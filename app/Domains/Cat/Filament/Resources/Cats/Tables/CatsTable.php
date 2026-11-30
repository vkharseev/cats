<?php

namespace App\Domains\Cat\Filament\Resources\Cats\Tables;

use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Filament\Resources\Cats\CatResource;
use App\Domains\Cat\Models\Cat;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Список справочника: имя, пол, возраст, мать и до трёх отцов с остатком.
 * Фильтры — пол и диапазон возраста 0..25; доступны редактирование и удаление.
 */
final class CatsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sex')
                    ->label('Пол')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof Sex ? $state->getLabel() : '—')
                    ->sortable(),
                TextColumn::make('age')
                    ->label('Возраст')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('mother.name')
                    ->label('Мать')
                    ->placeholder('—'),
                TextColumn::make('fathers_list')
                    ->label('Отцы')
                    ->state(fn (Cat $record): string => self::fathers($record))
                    ->wrap(),
                TextColumn::make('created_at')
                    ->label('Создана')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('md'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('sex')
                    ->label('Пол')
                    ->options(Sex::class),
                self::ageFilter(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Редактировать'),
                CatResource::deleteAction(),
            ])
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100]);
    }

    private static function fathers(Cat $record): string
    {
        $total = $record->fathers->count();

        if ($total === 0) {
            return '—';
        }

        $names = $record->fathers->take(3)->pluck('name')->implode(', ');

        return $total > 3
            ? "{$names} [... ещё ".($total - 3).']'
            : $names;
    }

    private static function ageFilter(): Filter
    {
        return Filter::make('age')
            ->label('Возраст')
            ->columns(2)
            ->schema([
                TextInput::make('age_from')
                    ->label('От')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(25),
                TextInput::make('age_to')
                    ->label('До')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(25),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when(
                    filled($data['age_from'] ?? null),
                    fn (Builder $query): Builder => $query->where('age', '>=', (int) $data['age_from']),
                )
                ->when(
                    filled($data['age_to'] ?? null),
                    fn (Builder $query): Builder => $query->where('age', '<=', (int) $data['age_to']),
                ))
            ->indicateUsing(function (array $data): array {
                $indicators = [];

                if (filled($data['age_from'] ?? null)) {
                    $indicators[] = Indicator::make('Возраст от '.$data['age_from'])
                        ->removeField('age_from');
                }

                if (filled($data['age_to'] ?? null)) {
                    $indicators[] = Indicator::make('Возраст до '.$data['age_to'])
                        ->removeField('age_to');
                }

                return $indicators;
            });
    }
}
