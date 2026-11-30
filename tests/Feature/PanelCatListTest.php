<?php

namespace Tests\Feature;

use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Filament\Resources\Cats\Pages\ListCats;
use App\Domains\Cat\Models\Cat;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

class PanelCatListTest extends CatTestCase
{
    public function test_list_shows_cats_with_mother_and_fathers(): void
    {
        $mother = $this->mother(['name' => 'Мурка']);
        $firstFather = $this->father(['name' => 'Барс']);
        $secondFather = $this->father(['name' => 'Том']);
        $kitten = $this->kitten($mother, [$firstFather, $secondFather], ['name' => 'Котёнок']);

        $this->actingAs($this->admin());

        Livewire::test(ListCats::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kitten, $mother, $firstFather, $secondFather])
            ->assertSee('Мурка')
            ->assertSee('Барс')
            ->assertSee('Том');
    }

    public function test_fathers_are_limited_to_three_with_a_remainder(): void
    {
        $mother = $this->mother();

        $fathers = collect(range(1, 5))
            ->map(fn (int $index): Cat => $this->father(['name' => 'Отец '.$index]))
            ->all();

        $kitten = $this->kitten($mother, $fathers, ['name' => 'Котёнок']);

        $this->actingAs($this->admin());

        Livewire::test(ListCats::class)
            ->searchTable('Котёнок')
            ->assertCanSeeTableRecords([$kitten])
            ->assertSee('Отец 1')
            ->assertSee('Отец 2')
            ->assertSee('Отец 3')
            ->assertDontSee('Отец 4')
            ->assertSee('[... ещё 2]');
    }

    public function test_list_can_be_filtered_by_sex(): void
    {
        $male = Cat::factory()->male()->create(['name' => 'Кот Фильтр']);
        $female = Cat::factory()->female()->create(['name' => 'Кошка Фильтр']);

        $this->actingAs($this->admin());

        Livewire::test(ListCats::class)
            ->filterTable('sex', Sex::Male)
            ->assertCanSeeTableRecords([$male])
            ->assertCanNotSeeTableRecords([$female]);
    }

    public function test_list_can_be_filtered_by_age_range(): void
    {
        $young = Cat::factory()->create(['name' => 'Молодая', 'age' => 1]);
        $middle = Cat::factory()->create(['name' => 'Средняя', 'age' => 5]);
        $old = Cat::factory()->create(['name' => 'Старая', 'age' => 20]);

        $this->actingAs($this->admin());

        Livewire::test(ListCats::class)
            ->filterTable('age', ['age_from' => 3, 'age_to' => 10])
            ->assertCanSeeTableRecords([$middle])
            ->assertCanNotSeeTableRecords([$young, $old]);
    }

    public function test_cat_can_be_deleted_from_the_list(): void
    {
        $cat = Cat::factory()->create(['name' => 'Удаляемая']);

        $this->actingAs($this->admin());

        Livewire::test(ListCats::class)
            ->callTableAction(DeleteAction::class, $cat)
            ->assertNotified('Кошка удалена.');

        $this->assertDatabaseMissing('cats', ['id' => $cat->id]);
    }

    public function test_list_is_paginated_by_twenty_five(): void
    {
        $cats = Cat::factory()->count(30)->create();

        $firstPage = $cats->sortByDesc('id')->take(25)->values();
        $secondPage = $cats->sortBy('id')->take(5)->values();

        $this->actingAs($this->admin());

        Livewire::test(ListCats::class)
            ->assertCanSeeTableRecords($firstPage)
            ->assertCanNotSeeTableRecords($secondPage)
            ->call('gotoPage', 2)
            ->assertCanSeeTableRecords($secondPage)
            ->assertCanNotSeeTableRecords($firstPage);
    }
}
