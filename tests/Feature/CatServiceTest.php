<?php

namespace Tests\Feature;

use App\Domains\Cat\Contracts\CatStoreInterface;
use App\Domains\Cat\Contracts\CatUpdateInterface;
use App\Domains\Cat\DTO\CreateCatDTO;
use App\Domains\Cat\DTO\UpdateCatDTO;
use App\Domains\Cat\Enums\Sex;
use Illuminate\Validation\ValidationException;

class CatServiceTest extends CatTestCase
{
    public function test_service_rejects_known_parents_without_a_mother(): void
    {
        try {
            resolve(CatStoreInterface::class)->store(
                new CreateCatDTO('Без матери', Sex::Male, 0, true, null, []),
            );

            $this->fail('Ожидалась ошибка валидации для кошки с известными родителями без матери.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('mother_id', $exception->errors());
        }
    }

    public function test_service_rejects_an_age_outside_the_allowed_range(): void
    {
        try {
            resolve(CatStoreInterface::class)->store(
                new CreateCatDTO('Слишком старая', Sex::Female, 26, false, null, []),
            );

            $this->fail('Ожидалась ошибка валидации возраста.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('age', $exception->errors());
        }
    }

    public function test_service_rejects_a_blank_name(): void
    {
        try {
            resolve(CatStoreInterface::class)->store(
                new CreateCatDTO('   ', Sex::Male, 2, false, null, []),
            );

            $this->fail('Ожидалась ошибка валидации имени.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }
    }

    public function test_parent_cannot_be_younger_than_its_child(): void
    {
        $mother = $this->mother(['age' => 1]);
        $this->kitten($mother, [], ['age' => 3]);

        try {
            resolve(CatUpdateInterface::class)->update(
                $mother,
                new UpdateCatDTO($mother->name, $mother->sex, 1, false, null, []),
            );

            $this->fail('Ожидалась ошибка валидации возраста родителя.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('age', $exception->errors());
        }
    }

    public function test_parent_can_be_edited_when_it_is_older_than_its_child(): void
    {
        $mother = $this->mother(['age' => 1]);
        $child = $this->kitten($mother, [], ['age' => 3]);

        $updated = resolve(CatUpdateInterface::class)->update(
            $mother,
            new UpdateCatDTO($mother->name, $mother->sex, 4, false, null, []),
        );

        $this->assertSame(4, $updated->age);
        $this->assertDatabaseHas('cats', ['id' => $child->id, 'age' => 3]);
    }

    public function test_child_cannot_be_as_old_as_its_parent(): void
    {
        $mother = $this->mother(['age' => 3]);
        $child = $this->kitten($mother, [], ['age' => 2]);

        try {
            resolve(CatUpdateInterface::class)->update(
                $child,
                new UpdateCatDTO($child->name, $child->sex, 3, true, $mother->id, []),
            );

            $this->fail('Ожидалась ошибка валидации возраста матери.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('mother_id', $exception->errors());
        }
    }

    public function test_parent_age_gap_is_read_from_config(): void
    {
        config(['cat.parent_min_age' => 3]);

        $mother = $this->mother(['age' => 5]);
        $child = $this->kitten($mother, [], ['age' => 3]);

        try {
            resolve(CatUpdateInterface::class)->update(
                $mother,
                new UpdateCatDTO($mother->name, $mother->sex, 5, false, null, []),
            );

            $this->fail('Ожидалась ошибка: разница в возрасте меньше настроенной.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('age', $exception->errors());
        }

        $updated = resolve(CatUpdateInterface::class)->update(
            $mother,
            new UpdateCatDTO($mother->name, $mother->sex, 6, false, null, []),
        );

        $this->assertSame(6, $updated->age);
        $this->assertDatabaseHas('cats', ['id' => $child->id, 'age' => 3]);
    }

    public function test_parent_threshold_is_read_from_config(): void
    {
        config(['cat.parent_min_age' => 5]);

        $mother = $this->mother(['age' => 4]);
        $this->kitten($mother);

        try {
            resolve(CatUpdateInterface::class)->update(
                $mother,
                new UpdateCatDTO($mother->name, $mother->sex, 4, false, null, []),
            );

            $this->fail('Ожидалась ошибка валидации возраста родителя.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('age', $exception->errors());
        }
    }
}
