<?php

namespace App\Domains\Cat\Repositories;

use App\Domains\Cat\DTO\CatFilterDTO;
use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Models\Cat;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Репозиторий справочника кошек: выборки, запись и проверки родословной.
 * Все SQL-запросы домена Cat сосредоточены здесь.
 */
final class CatRepository
{
    /**
     * @var list<string>
     */
    private const PARENT_RELATIONS = [
        'mother:id,name,sex,age',
        'fathers:id,name,sex,age',
    ];

    /**
     * @param  Cat  $model  Модель справочника.
     * @param  int  $parentMinAge  Минимальный возраст кошки, допущенной к роли родителя.
     */
    public function __construct(
        private readonly Cat $model,
        #[Config('cat.parent_min_age')] private readonly int $parentMinAge,
    ) {}

    /**
     * Базовый запрос справочника вместе с предзагруженными матерью и отцами.
     *
     * @return Builder<Cat>
     */
    public function query(): Builder
    {
        return $this->model->newQuery()->with(self::PARENT_RELATIONS);
    }

    /**
     * Догружает мать и отцов для ответа API.
     *
     * @param  Cat  $cat  Кошка.
     */
    public function loadParents(Cat $cat): Cat
    {
        return $cat->load(self::PARENT_RELATIONS);
    }

    /**
     * Выборка справочника с фильтрами пола и диапазона возраста.
     *
     * @param  CatFilterDTO  $filters  Параметры фильтрации.
     * @return Builder<Cat>
     */
    public function filteredQuery(CatFilterDTO $filters): Builder
    {
        return $this->query()
            ->when($filters->sex !== null, fn (Builder $query): Builder => $query->where('sex', $filters->sex))
            ->when($filters->ageFrom !== null, fn (Builder $query): Builder => $query->where('age', '>=', $filters->ageFrom))
            ->when($filters->ageTo !== null, fn (Builder $query): Builder => $query->where('age', '<=', $filters->ageTo))
            ->orderBy('id');
    }

    /**
     * Загружает кошек по ID одним запросом и индексирует результат по id.
     *
     * @param  list<int>  $ids  ID кошек.
     * @return array<int, Cat> Кошки, ключ массива — их id.
     */
    public function findManyByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->model->newQuery()
            ->whereKey($ids)
            ->get()
            ->keyBy('id')
            ->all();
    }

    /**
     * Кошки, подходящие на роль родителя: нужный пол и возраст не ниже порога.
     *
     * @param  Sex  $sex  Требуемый пол родителя.
     * @param  int|null  $excludeId  ID кошки, которую нужно исключить из выборки.
     * @return Builder<Cat>
     */
    public function parentQuery(Sex $sex, ?int $excludeId = null): Builder
    {
        return $this->model->newQuery()
            ->where('sex', $sex)
            ->where('age', '>=', $this->parentMinAge)
            ->when($excludeId !== null, fn (Builder $query): Builder => $query->whereKeyNot($excludeId))
            ->orderBy('name');
    }

    /**
     * Создаёт кошку с переданными атрибутами.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Cat
    {
        return $this->model->newQuery()->create($attributes);
    }

    /**
     * Обновляет атрибуты существующей кошки.
     *
     * @param  Cat  $cat  Редактируемая кошка.
     * @param  array<string, mixed>  $attributes
     */
    public function update(Cat $cat, array $attributes): Cat
    {
        $cat->update($attributes);

        return $cat;
    }

    /**
     * Синхронизирует список отцов кошки через pivot-таблицу cat_fathers.
     *
     * @param  Cat  $cat  Кошка.
     * @param  list<int>  $fatherIds  ID отцов.
     */
    public function syncFathers(Cat $cat, array $fatherIds): void
    {
        $cat->fathers()->sync($fatherIds);
    }

    /**
     * Удаляет кошку. Внешние ключи сами обнуляют mother_id у потомков
     * и каскадно удаляют записи cat_fathers.
     *
     * @param  Cat  $cat  Удаляемая кошка.
     */
    public function delete(Cat $cat): void
    {
        $cat->delete();
    }

    /**
     * Проверяет, есть ли у кошки сохранённые сведения о происхождении:
     * мать в cats.mother_id или хотя бы один отец в cat_fathers.
     *
     * @param  int  $id  ID кошки.
     */
    public function hasKnownParents(int $id): bool
    {
        $hasMother = $this->model->newQuery()
            ->whereKey($id)
            ->whereNotNull('mother_id')
            ->exists();

        return $hasMother || DB::table('cat_fathers')->where('cat_id', $id)->exists();
    }

    /**
     * Проверяет, создаст ли назначение предложенных родителей цикл в родословной.
     * Обходит предков вверх по mother_id и cat_fathers; visited защищает от
     * зависания на цикле, который уже есть в данных.
     *
     * @param  int  $catId  ID редактируемой кошки.
     * @param  list<int>  $proposedParentIds  ID предлагаемых матери и отцов.
     */
    public function wouldCreateCycle(int $catId, array $proposedParentIds): bool
    {
        $frontier = array_values(array_unique($proposedParentIds));
        $visited = [];

        while ($frontier !== []) {
            if (in_array($catId, $frontier, true)) {
                return true;
            }

            foreach ($frontier as $id) {
                $visited[$id] = true;
            }

            $motherIds = $this->model->newQuery()
                ->whereKey($frontier)
                ->whereNotNull('mother_id')
                ->pluck('mother_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $fatherIds = DB::table('cat_fathers')
                ->whereIn('cat_id', $frontier)
                ->pluck('father_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $frontier = array_values(array_filter(
                array_unique(array_merge($motherIds, $fatherIds)),
                static fn (int $id): bool => ! isset($visited[$id]),
            ));
        }

        return false;
    }

    /**
     * Максимальный возраст прямого потомка кошки по материнской и отцовской связям.
     *
     * @param  int  $id  ID кошки.
     * @return int|null Возраст самого старшего потомка или null, если потомков нет.
     */
    public function maxOffspringAge(int $id): ?int
    {
        $maxAsMother = $this->model->newQuery()
            ->where('mother_id', $id)
            ->max('age');

        $maxAsFather = $this->model->newQuery()
            ->whereIn('id', DB::table('cat_fathers')->where('father_id', $id)->select('cat_id'))
            ->max('age');

        $ages = array_filter(
            [$maxAsMother, $maxAsFather],
            static fn (mixed $age): bool => $age !== null,
        );

        return $ages === [] ? null : (int) max($ages);
    }

    /**
     * Есть ли у кошки котята, для которых она указана матерью.
     *
     * @param  int  $id  ID кошки.
     */
    public function hasOffspringAsMother(int $id): bool
    {
        return $this->model->newQuery()->where('mother_id', $id)->exists();
    }

    /**
     * Есть ли котята, для которых кошка указана одним из отцов.
     *
     * @param  int  $id  ID кошки.
     */
    public function hasOffspringAsFather(int $id): bool
    {
        return DB::table('cat_fathers')->where('father_id', $id)->exists();
    }
}
