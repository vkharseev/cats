<?php

namespace Tests\Feature;

use App\Domains\Cat\Contracts\CatUpdateInterface;
use App\Domains\Cat\DTO\UpdateCatDTO;
use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;
use App\Domains\Cat\Repositories\CatRepository;
use Closure;
use Illuminate\Validation\ValidationException;

class CatCycleTest extends CatTestCase
{
    public function test_update_rejects_a_mother_who_is_a_descendant(): void
    {
        $grandmother = $this->mother(['name' => 'Бабушка', 'age' => 6]);
        $mother = $this->kitten($grandmother, [], ['name' => 'Мама', 'sex' => Sex::Female, 'age' => 4]);
        $daughter = $this->kitten($mother, [], ['name' => 'Дочь', 'sex' => Sex::Female, 'age' => 3]);

        $this->assertValidationError('mother_id', fn (): Cat => $this->update(
            $grandmother,
            hasParents: true,
            motherId: $daughter->id,
        ));
    }

    public function test_update_rejects_a_father_who_is_a_descendant(): void
    {
        $father = $this->father(['name' => 'Отец', 'age' => 5]);
        $son = $this->kitten($this->mother(), [$father], ['name' => 'Сын', 'sex' => Sex::Male, 'age' => 3]);
        $otherMother = $this->mother(['name' => 'Другая мать', 'age' => 4]);

        $this->assertValidationError('father_ids', fn (): Cat => $this->update(
            $father,
            hasParents: true,
            motherId: $otherMother->id,
            fatherIds: [$son->id],
        ));
    }

    public function test_update_detects_a_cycle_through_three_generations(): void
    {
        $greatGrandmother = $this->mother(['name' => 'Прабабушка', 'age' => 8]);
        $grandmother = $this->kitten($greatGrandmother, [], ['name' => 'Бабушка', 'sex' => Sex::Female, 'age' => 6]);
        $father = $this->kitten($grandmother, [], ['name' => 'Отец', 'sex' => Sex::Male, 'age' => 4]);
        $otherMother = $this->mother(['name' => 'Другая мать', 'age' => 5]);

        $this->assertValidationError('father_ids', fn (): Cat => $this->update(
            $greatGrandmother,
            hasParents: true,
            motherId: $otherMother->id,
            fatherIds: [$father->id],
        ));
    }

    public function test_cycle_check_terminates_when_the_data_already_contains_a_cycle(): void
    {
        $first = $this->mother(['age' => 5]);
        $second = $this->mother(['age' => 5]);

        $first->update(['mother_id' => $second->id]);
        $second->update(['mother_id' => $first->id]);

        $repository = resolve(CatRepository::class);

        $this->assertTrue($repository->wouldCreateCycle($first->id, [$second->id]));
        $this->assertFalse($repository->wouldCreateCycle($this->mother()->id, [$first->id]));
    }

    /**
     * @param  list<int>  $fatherIds
     */
    private function update(Cat $cat, bool $hasParents = false, ?int $motherId = null, array $fatherIds = []): Cat
    {
        return resolve(CatUpdateInterface::class)->update(
            $cat,
            new UpdateCatDTO($cat->name, $cat->sex, $cat->age, $hasParents, $motherId, $fatherIds),
        );
    }

    private function assertValidationError(string $field, Closure $callback): void
    {
        try {
            $callback();
            $this->fail("Ожидалась ошибка валидации по полю {$field}.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }
}
