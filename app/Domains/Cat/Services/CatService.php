<?php

namespace App\Domains\Cat\Services;

use App\Domains\Cat\Contracts\CatsInterface;
use App\Domains\Cat\DTO\CatFilterDTO;
use App\Domains\Cat\DTO\CreateCatDTO;
use App\Domains\Cat\DTO\UpdateCatDTO;
use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;
use App\Domains\Cat\Repositories\CatRepository;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Override;

/**
 * Справочник кошек: чтение списка и запись с проверкой инвариантов рода.
 * Все запросы к БД идут через CatRepository.
 */
final readonly class CatService implements CatsInterface
{
    /**
     * @param  CatRepository  $cats  Репозиторий справочника.
     * @param  int  $parentMinAge  Минимальный возраст кошки, допущенной к роли родителя.
     */
    public function __construct(
        private CatRepository $cats,
        #[Config('cat.parent_min_age')] private int $parentMinAge,
    ) {}

    /**
     * Базовый запрос справочника с предзагруженными матерью и отцами.
     *
     * @return Builder<Cat>
     */
    #[Override]
    public function query(): Builder
    {
        return $this->cats->query();
    }

    /**
     * Выборка справочника с фильтрами пола и диапазона возраста.
     *
     * @param  CatFilterDTO  $filters  Параметры фильтрации.
     * @return Builder<Cat>
     */
    #[Override]
    public function filteredQuery(CatFilterDTO $filters): Builder
    {
        return $this->cats->filteredQuery($filters);
    }

    /**
     * Варианты для select матери/отцов: подходящий пол и возраст не ниже порога.
     *
     * @param  Sex  $sex  Требуемый пол родителя.
     * @param  int|null  $excludeId  Кошка, которую нужно исключить (обычно редактируемая).
     * @return array<int, string> Пары «id кошки => подпись для select».
     */
    #[Override]
    public function parentOptions(Sex $sex, ?int $excludeId = null): array
    {
        return $this->cats->parentQuery($sex, $excludeId)
            ->get(['id', 'name', 'age'])
            ->mapWithKeys(fn (Cat $cat): array => [$cat->id => "{$cat->name} ({$cat->age} г.)"])
            ->all();
    }

    /**
     * Создаёт кошку и при необходимости привязывает мать и отцов.
     *
     * @param  CreateCatDTO  $dto  Проверенные данные новой кошки.
     * @return Cat Кошка с предзагруженными матерью и отцами.
     *
     * @throws ValidationException
     */
    #[Override]
    public function store(CreateCatDTO $dto): Cat
    {
        return DB::transaction(function () use ($dto): Cat {
            $this->assertCatData($dto->name, $dto->age, $dto->hasParents, $dto->motherId);
            $this->assertParentRules($dto->motherId, $dto->fatherIds, $dto->age);

            $cat = $this->cats->create([
                'name' => $dto->name,
                'sex' => $dto->sex,
                'age' => $dto->age,
                'mother_id' => $dto->hasParents ? $dto->motherId : null,
            ]);

            $this->cats->syncFathers($cat, $dto->hasParents ? $dto->fatherIds : []);

            return $this->cats->loadParents($cat);
        });
    }

    /**
     * Обновляет кошку, проверяя смену пола и корректность родителей.
     *
     * @param  Cat  $cat  Редактируемая кошка.
     * @param  UpdateCatDTO  $dto  Полное новое состояние кошки.
     * @return Cat Кошка с предзагруженными матерью и отцами.
     *
     * @throws ValidationException
     */
    #[Override]
    public function update(Cat $cat, UpdateCatDTO $dto): Cat
    {
        return DB::transaction(function () use ($cat, $dto): Cat {
            $this->assertCatData($dto->name, $dto->age, $dto->hasParents, $dto->motherId);
            $this->assertSexChangeAllowed($cat, $dto);
            $this->assertParentsNotCleared($cat, $dto);
            $this->assertParentAgeAllowed($cat, $dto->age);
            $this->assertParentRules($dto->motherId, $dto->fatherIds, $dto->age, $cat->id);

            $this->cats->update($cat, [
                'name' => $dto->name,
                'sex' => $dto->sex,
                'age' => $dto->age,
                'mother_id' => $dto->hasParents ? $dto->motherId : null,
            ]);

            $this->cats->syncFathers($cat, $dto->hasParents ? $dto->fatherIds : []);

            return $this->cats->loadParents($cat);
        });
    }

    /**
     * Удаляет кошку. Потомки остаются в справочнике: у них обнуляется mother_id,
     * а записи cat_fathers удаляются каскадно.
     *
     * @param  Cat  $cat  Удаляемая кошка.
     */
    #[Override]
    public function destroy(Cat $cat): void
    {
        DB::transaction(function () use ($cat): void {
            $this->cats->delete($cat);
        });
    }

    /**
     * Проверяет базовые поля кошки, не зависящие от родителей.
     *
     * @param  string  $name  Кличка.
     * @param  int  $age  Возраст в годах.
     * @param  bool  $hasParents  Признак того, что родители известны.
     * @param  int|null  $motherId  ID матери (обязателен, если родители известны).
     *
     * @throws ValidationException
     */
    private function assertCatData(string $name, int $age, bool $hasParents, ?int $motherId): void
    {
        if (trim($name) === '') {
            throw ValidationException::withMessages([
                'name' => ['Укажите кличку.'],
            ]);
        }

        if (mb_strlen($name) > 255) {
            throw ValidationException::withMessages([
                'name' => ['Кличка не должна быть длиннее 255 символов.'],
            ]);
        }

        if ($age < 0 || $age > 25) {
            throw ValidationException::withMessages([
                'age' => ['Возраст должен быть от 0 до 25 лет.'],
            ]);
        }

        if ($hasParents && $motherId === null) {
            throw ValidationException::withMessages([
                'mother_id' => ['Если родители известны, нужно выбрать мать.'],
            ]);
        }
    }

    /**
     * Не позволяет сменить пол кошке, которая уже участвует в родословной
     * в противоположной роли (мать или отец).
     *
     * @param  Cat  $cat  Текущее состояние кошки.
     * @param  UpdateCatDTO  $dto  Новые данные.
     *
     * @throws ValidationException
     */
    private function assertSexChangeAllowed(Cat $cat, UpdateCatDTO $dto): void
    {
        if ($dto->sex === $cat->sex) {
            return;
        }

        if ($dto->sex === Sex::Male && $this->cats->hasOffspringAsMother($cat->id)) {
            throw ValidationException::withMessages([
                'sex' => ['Нельзя сменить пол на male: кошка уже указана матерью котят.'],
            ]);
        }

        if ($dto->sex === Sex::Female && $this->cats->hasOffspringAsFather($cat->id)) {
            throw ValidationException::withMessages([
                'sex' => ['Нельзя сменить пол на female: кот уже указан отцом котят.'],
            ]);
        }
    }

    /**
     * Не позволяет пометить родителей неизвестными, если в БД уже сохранены
     * мать или отцы: выбор «Нет» не должен удалять сведения о происхождении.
     *
     * @param  Cat  $cat  Текущее состояние кошки.
     * @param  UpdateCatDTO  $dto  Новые данные.
     *
     * @throws ValidationException
     */
    private function assertParentsNotCleared(Cat $cat, UpdateCatDTO $dto): void
    {
        if ($dto->hasParents) {
            return;
        }

        if ($this->cats->hasKnownParents($cat->id)) {
            throw ValidationException::withMessages([
                'has_parents' => ['Нельзя указать, что родители неизвестны: у кошки уже есть мать или отцы.'],
            ]);
        }
    }

    /**
     * Проверяет возраст кошки, у которой уже есть потомки: родитель должен быть
     * старше любого своего потомка минимум на parentMinAge лет и не младше порога.
     *
     * @param  Cat  $cat  Текущее состояние кошки.
     * @param  int  $age  Новый возраст.
     *
     * @throws ValidationException
     */
    private function assertParentAgeAllowed(Cat $cat, int $age): void
    {
        $maxOffspringAge = $this->cats->maxOffspringAge($cat->id);

        if ($maxOffspringAge === null) {
            return;
        }

        if ($age < $maxOffspringAge + $this->parentMinAge) {
            throw ValidationException::withMessages([
                'age' => ['Возраст родителя должен быть больше возраста потомка минимум на '.$this->parentMinAge.' г.'],
            ]);
        }
    }

    /**
     * Проверяет инварианты родословной: пол и возраст родителей, отсутствие
     * самопородительства, дублей и совпадения матери с отцом, циклов и
     * нарушения возрастной иерархии «родитель старше потомка на parentMinAge».
     *
     * @param  int|null  $motherId  ID выбранной матери.
     * @param  list<int>  $fatherIds  ID выбранных отцов.
     * @param  int  $catAge  Возраст редактируемой кошки.
     * @param  int|null  $selfId  ID редактируемой кошки (для проверки на себя).
     *
     * @throws ValidationException
     */
    private function assertParentRules(?int $motherId, array $fatherIds, int $catAge, ?int $selfId = null): void
    {
        $minAge = $this->parentMinAge;

        if ($selfId !== null && $motherId === $selfId) {
            throw ValidationException::withMessages([
                'mother_id' => ['Кошка не может быть матерью самой себе.'],
            ]);
        }

        if ($selfId !== null && in_array($selfId, $fatherIds, true)) {
            throw ValidationException::withMessages([
                'father_ids' => ['Кошка не может быть отцом самой себе.'],
            ]);
        }

        $parentIds = $fatherIds;

        if ($motherId !== null) {
            $parentIds[] = $motherId;
        }

        $parents = $parentIds
                |> array_unique(...)
                |> array_values(...)
                |> $this->cats->findManyByIds(...);

        if ($motherId !== null) {
            $mother = $parents[$motherId] ?? null;

            if ($mother === null || $mother->sex !== Sex::Female || $mother->age < $minAge) {
                throw ValidationException::withMessages([
                    'mother_id' => ['В качестве матери можно выбрать только кошку female не младше '.$minAge.' г.'],
                ]);
            }
        }

        if ($motherId !== null && in_array($motherId, $fatherIds, true)) {
            throw ValidationException::withMessages([
                'father_ids' => ['Мать не может одновременно быть отцом.'],
            ]);
        }

        if (count($fatherIds) !== count(array_unique($fatherIds))) {
            throw ValidationException::withMessages([
                'father_ids' => ['Отцы не должны повторяться.'],
            ]);
        }

        foreach ($fatherIds as $fatherId) {
            $father = $parents[$fatherId] ?? null;

            if ($father === null || $father->sex !== Sex::Male || $father->age < $minAge) {
                throw ValidationException::withMessages([
                    'father_ids' => ['В качестве отца можно выбрать только кота male не младше '.$minAge.' г.'],
                ]);
            }
        }

        if ($selfId !== null) {
            if ($motherId !== null && $this->cats->wouldCreateCycle($selfId, [$motherId])) {
                throw ValidationException::withMessages([
                    'mother_id' => ['Нельзя выбрать мать: выбранная кошка является потомком этой кошки.'],
                ]);
            }

            if ($fatherIds !== [] && $this->cats->wouldCreateCycle($selfId, $fatherIds)) {
                throw ValidationException::withMessages([
                    'father_ids' => ['Нельзя выбрать отца: выбранный кот является потомком этой кошки.'],
                ]);
            }
        }

        if ($motherId !== null) {
            $mother = $parents[$motherId];

            if ($mother->age < $catAge + $minAge) {
                throw ValidationException::withMessages([
                    'mother_id' => ['Возраст матери должен быть больше возраста кошки минимум на '.$minAge.' г.'],
                ]);
            }
        }

        foreach ($fatherIds as $fatherId) {
            $father = $parents[$fatherId] ?? null;

            if ($father !== null && $father->age < $catAge + $minAge) {
                throw ValidationException::withMessages([
                    'father_ids' => ['Возраст отца должен быть больше возраста кошки минимум на '.$minAge.' г.'],
                ]);
            }
        }
    }
}
