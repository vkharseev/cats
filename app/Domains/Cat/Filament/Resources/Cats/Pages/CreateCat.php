<?php

namespace App\Domains\Cat\Filament\Resources\Cats\Pages;

use App\Domains\Cat\Contracts\CatStoreInterface;
use App\Domains\Cat\Filament\Concerns\HandlesCatValidationErrors;
use App\Domains\Cat\Filament\Resources\Cats\CatResource;
use App\Domains\Cat\Filament\Resources\Cats\Schemas\CatForm;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Override;

final class CreateCat extends CreateRecord
{
    use HandlesCatValidationErrors;

    #[Override]
    protected static string $resource = CatResource::class;

    #[Override]
    protected function getRedirectUrl(): string
    {
        return CatResource::getUrl('index');
    }

    #[Override]
    protected function getCreatedNotificationTitle(): string
    {
        return 'Справочник пополнён.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Override]
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return resolve(CatStoreInterface::class)->store(CatForm::createData($data));
        } catch (ValidationException $exception) {
            $this->rethrowForForm($exception);
        }
    }
}
