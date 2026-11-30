<?php

namespace App\Domains\Cat\Filament\Resources\Cats\Schemas;

use App\Domains\Cat\Contracts\CatIndexInterface;
use App\Domains\Cat\DTO\CreateCatDTO;
use App\Domains\Cat\DTO\UpdateCatDTO;
use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Форма кошки: родители известны или нет. Если известны — показываются мать
 * (обязательна) и отцы (любое число, можно не указывать); списки уже
 * отфильтрованы по полу и возрасту. У кошки с сохранёнными родителями radio
 * скрыт, чтобы происхождение нельзя было обнулить через форму.
 */
final class CatForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextInput::make('name')
                                    ->label('Имя')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('age')
                                    ->label('Возраст (лет)')
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(25)
                                    ->required(),
                                Select::make('sex')
                                    ->label('Пол')
                                    ->options(Sex::class)
                                    ->required(),
                                Radio::make('has_parents')
                                    ->label('Родители известны?')
                                    ->boolean(trueLabel: 'Да', falseLabel: 'Нет')
                                    ->inline()
                                    ->live()
                                    ->default(false)
                                    ->visible(fn (?Cat $record): bool => ! self::hasKnownParents($record)),
                            ]),
                        Group::make()
                            ->schema([
                                Select::make('mother_id')
                                    ->label('Мать')
                                    ->options(fn (?Cat $record): array => resolve(CatIndexInterface::class)
                                        ->parentOptions(Sex::Female, $record?->id))
                                    ->searchable()
                                    ->preload()
                                    ->required(fn (Get $get, ?Cat $record): bool => self::shouldShowParents($get, $record))
                                    ->visible(fn (Get $get, ?Cat $record): bool => self::shouldShowParents($get, $record))
                                    ->helperText('Мать обязательна, если родители известны.'),
                                Select::make('father_ids')
                                    ->label('Отцы (можно несколько)')
                                    ->options(fn (?Cat $record): array => resolve(CatIndexInterface::class)
                                        ->parentOptions(Sex::Male, $record?->id))
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->visible(fn (Get $get, ?Cat $record): bool => self::shouldShowParents($get, $record))
                                    ->helperText('Отцов можно не указывать, если они неизвестны.'),
                            ]),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function createData(array $data): CreateCatDTO
    {
        return CreateCatDTO::fromArray($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function updateData(array $data, Cat $cat): UpdateCatDTO
    {
        return UpdateCatDTO::fromArray($data, $cat);
    }

    /**
     * У кошки уже сохранены сведения о происхождении.
     */
    private static function hasKnownParents(?Cat $record): bool
    {
        return $record !== null && ($record->mother_id !== null || $record->fathers->isNotEmpty());
    }

    /**
     * Блок родителей показывается по значению radio, а для существующей кошки —
     * ещё и по фактически сохранённым родителям (radio в этом случае скрыт).
     */
    private static function shouldShowParents(Get $get, ?Cat $record): bool
    {
        return self::hasKnownParents($record) || (bool) $get('has_parents');
    }
}
