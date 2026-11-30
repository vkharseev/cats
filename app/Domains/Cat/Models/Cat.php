<?php

namespace App\Domains\Cat\Models;

use App\Domains\Cat\Enums\Sex;
use Database\Factories\CatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * Кошка справочника: кличка, пол, возраст и связи родословной.
 *
 * @property int $id
 * @property string $name
 * @property Sex $sex
 * @property int $age
 * @property int|null $mother_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Cat|null $mother
 * @property-read Collection<int, Cat> $children
 * @property-read Collection<int, Cat> $fathers
 * @property-read Collection<int, Cat> $offspringAsFather
 */
#[Fillable(['name', 'sex', 'age', 'mother_id'])]
#[Table('cats')]
#[UseFactory(CatFactory::class)]
class Cat extends Model
{
    /** @use HasFactory<CatFactory> */
    use HasFactory;

    /**
     * Приведения типов: пол хранится как enum Sex, возраст — целое число.
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
            'age' => 'integer',
        ];
    }

    /**
     * Мать кошки (если родители известны).
     *
     * @return BelongsTo<Cat, $this>
     */
    public function mother(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'mother_id'
        );
    }

    /**
     * Котята, для которых эта кошка указана матерью.
     *
     * @return HasMany<Cat, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(
            self::class,
            'mother_id'
        );
    }

    /**
     * Возможные отцы кошки (если родители известны).
     *
     * @return BelongsToMany<Cat, $this>
     */
    public function fathers(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'cat_fathers',
            'cat_id',
            'father_id'
        )
            ->orderBy('cats.id');
    }

    /**
     * Котята, для которых эта кошка указана одним из отцов.
     *
     * @return BelongsToMany<Cat, $this>
     */
    public function offspringAsFather(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'cat_fathers',
            'father_id',
            'cat_id'
        );
    }
}
