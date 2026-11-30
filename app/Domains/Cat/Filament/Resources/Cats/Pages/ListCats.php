<?php

namespace App\Domains\Cat\Filament\Resources\Cats\Pages;

use App\Domains\Cat\Filament\Resources\Cats\CatResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

final class ListCats extends ListRecords
{
    #[Override]
    protected static string $resource = CatResource::class;

    /**
     * @return array<int, CreateAction>
     */
    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Добавить кошку'),
        ];
    }
}
