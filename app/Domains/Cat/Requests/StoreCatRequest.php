<?php

namespace App\Domains\Cat\Requests;

use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Requests\Concerns\PreparesCatInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCatRequest extends FormRequest
{
    use PreparesCatInput;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $minAge = (int) config('cat.parent_min_age');

        $motherRule = Rule::exists('cats', 'id')
            ->where(fn ($query) => $query->where('sex', Sex::Female->value)->where('age', '>=', $minAge));

        $fatherRule = Rule::exists('cats', 'id')
            ->where(fn ($query) => $query->where('sex', Sex::Male->value)->where('age', '>=', $minAge));

        return [
            'name' => ['required', 'string', 'max:255'],
            'sex' => ['required', Rule::enum(Sex::class)],
            'age' => ['required', 'integer', 'min:0', 'max:25'],
            'has_parents' => ['required', 'boolean'],
            'mother_id' => [
                Rule::requiredIf(fn (): bool => $this->boolean('has_parents')),
                'nullable',
                'integer',
                $motherRule,
            ],
            'father_ids' => ['nullable', 'array'],
            'father_ids.*' => ['integer', 'distinct', $fatherRule],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Укажите кличку.',
            'sex.required' => 'Выберите пол.',
            'sex.enum' => 'Некорректный пол.',
            'age.required' => 'Укажите возраст.',
            'age.integer' => 'Возраст должен быть целым числом.',
            'age.min' => 'Возраст не может быть отрицательным.',
            'age.max' => 'Возраст не может быть больше 25.',
            'has_parents.required' => 'Укажите, известны ли родители.',
            'mother_id.required' => 'Если родители известны, нужно выбрать мать.',
            'mother_id.exists' => 'Выбранная кошка не может быть матерью.',
            'father_ids.*.exists' => 'Выбранный кот не может быть отцом.',
            'father_ids.*.distinct' => 'Отцы не должны повторяться.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $motherId = $this->input('mother_id');
                $fatherIds = array_map('intval', (array) $this->input('father_ids', []));

                if ($motherId !== null && in_array((int) $motherId, $fatherIds, true)) {
                    $validator->errors()->add('father_ids', 'Мать не может одновременно быть отцом.');
                }
            },
        ];
    }
}
