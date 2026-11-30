<?php

namespace App\Domains\Cat\Requests\Concerns;

trait PreparesCatInput
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['sex', 'age'] as $key) {
            $value = $this->input($key);

            if (is_string($value) && ctype_digit($value)) {
                $merge[$key] = (int) $value;
            }
        }

        $hasParents = $this->input('has_parents');

        if (is_bool($hasParents) || in_array($hasParents, [0, 1, '0', '1', 'false', 'true'], true)) {
            $merge['has_parents'] = filter_var($hasParents, FILTER_VALIDATE_BOOLEAN);
        }

        $fatherIds = $this->input('father_ids');

        if (is_string($fatherIds)) {
            $merge['father_ids'] = $fatherIds === ''
                ? []
                : array_values(array_filter(explode(',', $fatherIds)));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }
}
