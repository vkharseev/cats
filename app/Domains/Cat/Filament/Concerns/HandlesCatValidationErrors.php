<?php

namespace App\Domains\Cat\Filament\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * Сервис бросает ошибки с именами полей модели (mother_id, sex, ...), а форма
 * Filament показывает их по путям состояния (data.mother_id, data.sex, ...).
 */
trait HandlesCatValidationErrors
{
    protected function rethrowForForm(ValidationException $exception): never
    {
        $prefix = $this->form->getStatePath();

        throw ValidationException::withMessages(
            collect($exception->errors())
                ->mapWithKeys(static fn (array $messages, string $field): array => [
                    (filled($prefix) ? "{$prefix}.{$field}" : $field) => $messages,
                ])
                ->all(),
        );
    }
}
