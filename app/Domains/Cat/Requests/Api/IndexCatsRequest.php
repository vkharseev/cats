<?php

namespace App\Domains\Cat\Requests\Api;

use App\Domains\Cat\Enums\Sex;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class IndexCatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sex' => ['nullable', 'integer', Rule::enum(Sex::class)],
            'age_from' => ['nullable', 'integer', 'min:0', 'max:25'],
            'age_to' => ['nullable', 'integer', 'min:0', 'max:25'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sex.integer' => 'Пол должен быть числом.',
            'sex.enum' => 'Некорректный пол.',
            'age_from.integer' => 'Начало диапазона возраста должно быть числом.',
            'age_from.min' => 'Начало диапазона возраста не может быть меньше 0.',
            'age_from.max' => 'Начало диапазона возраста не может быть больше 25.',
            'age_to.integer' => 'Конец диапазона возраста должен быть числом.',
            'age_to.min' => 'Конец диапазона возраста не может быть меньше 0.',
            'age_to.max' => 'Конец диапазона возраста не может быть больше 25.',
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

                $ageFrom = $this->input('age_from');
                $ageTo = $this->input('age_to');

                if ($ageFrom !== null && $ageTo !== null && (int) $ageFrom > (int) $ageTo) {
                    $validator->errors()->add('age_to', 'Возраст «до» не может быть меньше возраста «от».');
                }
            },
        ];
    }
}
