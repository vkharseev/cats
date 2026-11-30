<?php

namespace App\Domains\Cat\Filament\Resources\Cats;

use App\Domains\Cat\Contracts\CatDestroyInterface;
use App\Domains\Cat\Contracts\CatIndexInterface;
use App\Domains\Cat\Filament\Resources\Cats\Pages\CreateCat;
use App\Domains\Cat\Filament\Resources\Cats\Pages\EditCat;
use App\Domains\Cat\Filament\Resources\Cats\Pages\ListCats;
use App\Domains\Cat\Filament\Resources\Cats\Schemas\CatForm;
use App\Domains\Cat\Filament\Resources\Cats\Tables\CatsTable;
use App\Domains\Cat\Models\Cat;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Справочник кошек в админке. Список читается через CatIndexInterface,
 * запись идёт через CatStoreInterface / CatUpdateInterface, удаление —
 * через CatDestroyInterface.
 */
final class CatResource extends Resource
{
    #[Override]
    protected static ?string $model = Cat::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    #[Override]
    protected static ?string $recordTitleAttribute = 'name';

    #[Override]
    protected static ?int $navigationSort = 10;

    #[Override]
    public static function getNavigationGroup(): string
    {
        return 'Справочник';
    }

    #[Override]
    public static function getNavigationLabel(): string
    {
        return 'Кошки';
    }

    #[Override]
    public static function getModelLabel(): string
    {
        return 'Кошка';
    }

    #[Override]
    public static function getPluralModelLabel(): string
    {
        return 'Кошки';
    }

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return CatForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return CatsTable::configure($table);
    }

    /**
     * @return Builder<Cat>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return resolve(CatIndexInterface::class)->query();
    }

    /**
     * Действие удаления для таблицы и страницы редактирования.
     * Удаление идёт через доменный сервис, а не через модель Filament.
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->label('Удалить')
            ->modalHeading('Удалить кошку?')
            ->modalDescription('Кошка будет удалена из справочника. У её потомков мать станет неизвестной, а связи с отцами будут удалены.')
            ->modalSubmitActionLabel('Удалить')
            ->successNotificationTitle('Кошка удалена.')
            ->using(static function (Cat $record): bool {
                resolve(CatDestroyInterface::class)->destroy($record);

                return true;
            });
    }

    /**
     * @return array<string, PageRegistration>
     */
    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListCats::route('/'),
            'create' => CreateCat::route('/create'),
            'edit' => EditCat::route('/{record}/edit'),
        ];
    }
}
