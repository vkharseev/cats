<?php

namespace App\Domains\Cat\Filament\Resources\Cats\Pages;

use App\Domains\Cat\Contracts\CatUpdateInterface;
use App\Domains\Cat\Filament\Concerns\HandlesCatValidationErrors;
use App\Domains\Cat\Filament\Resources\Cats\CatResource;
use App\Domains\Cat\Filament\Resources\Cats\Schemas\CatForm;
use App\Domains\Cat\Models\Cat;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use LogicException;
use Override;

final class EditCat extends EditRecord
{
    use HandlesCatValidationErrors;

    #[Override]
    protected static string $resource = CatResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $cat = $this->cat();

        $data['has_parents'] = $cat->mother_id !== null || $cat->fathers->isNotEmpty();
        $data['father_ids'] = $cat->fathers->modelKeys();

        return $data;
    }

    /**
     * @return array<int, DeleteAction>
     */
    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            CatResource::deleteAction(),
        ];
    }

    #[Override]
    protected function getRedirectUrl(): string
    {
        return CatResource::getUrl('index');
    }

    #[Override]
    protected function getSavedNotificationTitle(): string
    {
        return 'Изменения сохранены.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Override]
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Cat) {
            throw new LogicException('Страница редактирует только кошек.');
        }

        try {
            return resolve(CatUpdateInterface::class)->update(
                $record,
                CatForm::updateData($data, $record),
            );
        } catch (ValidationException $exception) {
            $this->rethrowForForm($exception);
        }
    }

    private function cat(): Cat
    {
        if (! $this->record instanceof Cat) {
            throw new LogicException('Страница редактирует только кошек.');
        }

        return $this->record;
    }
}
