<?php

namespace Tests\Feature;

use App\Domains\Cat\Contracts\CatIndexInterface;
use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Filament\Resources\Cats\Pages\CreateCat;
use App\Domains\Cat\Models\Cat;
use Livewire\Livewire;

class PanelCatCreateTest extends CatTestCase
{
    public function test_cat_without_known_parents_can_be_created(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Взрослая',
                'sex' => Sex::Male->value,
                'age' => 2,
                'has_parents' => 0,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified('Справочник пополнён.');

        $this->assertDatabaseHas('cats', [
            'name' => 'Взрослая',
            'sex' => Sex::Male->value,
            'age' => 2,
            'mother_id' => null,
        ]);
    }

    public function test_parent_fields_are_hidden_when_parents_are_unknown(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm(['has_parents' => 0])
            ->assertFormFieldHidden('mother_id')
            ->assertFormFieldHidden('father_ids');
    }

    public function test_parent_fields_are_visible_when_parents_are_known(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm(['has_parents' => 1])
            ->assertFormFieldVisible('mother_id')
            ->assertFormFieldVisible('father_ids');
    }

    public function test_cat_with_known_parents_can_be_created_with_mother_and_multiple_fathers(): void
    {
        $mother = $this->mother();
        $firstFather = $this->father();
        $secondFather = $this->father();

        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Котёнок',
                'sex' => Sex::Female->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $mother->id,
                'father_ids' => [$firstFather->id, $secondFather->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified('Справочник пополнён.');

        $kitten = Cat::query()->where('name', 'Котёнок')->firstOrFail();

        $this->assertSame($mother->id, $kitten->mother_id);
        $this->assertDatabaseHas('cat_fathers', ['cat_id' => $kitten->id, 'father_id' => $firstFather->id]);
        $this->assertDatabaseHas('cat_fathers', ['cat_id' => $kitten->id, 'father_id' => $secondFather->id]);
    }

    public function test_cat_with_known_parents_can_be_created_without_fathers(): void
    {
        $mother = $this->mother();

        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Котёнок без отца',
                'sex' => Sex::Male->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $mother->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $kitten = Cat::query()->where('name', 'Котёнок без отца')->firstOrFail();

        $this->assertSame($mother->id, $kitten->mother_id);
        $this->assertSame(0, $kitten->fathers()->count());
    }

    public function test_mother_is_required_when_parents_are_known(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Без матери',
                'sex' => Sex::Female->value,
                'age' => 0,
                'has_parents' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['mother_id' => 'required'])
            ->assertNotNotified();

        $this->assertDatabaseMissing('cats', ['name' => 'Без матери']);
    }

    public function test_mother_must_be_female(): void
    {
        $male = $this->father();

        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Неправильная мать',
                'sex' => Sex::Female->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $male->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['mother_id'])
            ->assertNotNotified();

        $this->assertDatabaseMissing('cats', ['name' => 'Неправильная мать']);
    }

    public function test_father_must_be_male(): void
    {
        $mother = $this->mother();
        $female = $this->mother();

        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Неправильный отец',
                'sex' => Sex::Female->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $mother->id,
                'father_ids' => [$female->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['father_ids.0'])
            ->assertNotNotified();

        $this->assertDatabaseMissing('cats', ['name' => 'Неправильный отец']);
    }

    public function test_parent_cannot_be_younger_than_the_configured_threshold(): void
    {
        $youngMother = $this->mother(['age' => 0]);

        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Юная мать',
                'sex' => Sex::Female->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $youngMother->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['mother_id']);

        $youngFather = $this->father(['age' => 0]);
        $mother = $this->mother();

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Юный отец',
                'sex' => Sex::Male->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $mother->id,
                'father_ids' => [$youngFather->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['father_ids.0']);
    }

    public function test_parent_threshold_can_be_configured(): void
    {
        config(['cat.parent_min_age' => 2]);

        $youngMother = $this->mother(['age' => 1]);

        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Порог',
                'sex' => Sex::Female->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $youngMother->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['mother_id']);
    }

    public function test_duplicate_fathers_are_rejected(): void
    {
        $mother = $this->mother();
        $father = $this->father();

        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Дубли',
                'sex' => Sex::Male->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $mother->id,
                'father_ids' => [$father->id, $father->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['father_ids.0'])
            ->assertNotNotified();
    }

    public function test_mother_cannot_also_be_a_father(): void
    {
        $mother = $this->mother();

        $this->actingAs($this->admin());

        Livewire::test(CreateCat::class)
            ->fillForm([
                'name' => 'Мать-отец',
                'sex' => Sex::Female->value,
                'age' => 0,
                'has_parents' => 1,
                'mother_id' => $mother->id,
                'father_ids' => [$mother->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['father_ids.0'])
            ->assertNotNotified();
    }

    public function test_parent_options_exclude_cats_below_the_age_threshold(): void
    {
        $youngMother = $this->mother(['name' => 'Юная Мать', 'age' => 0]);
        $adultMother = $this->mother(['name' => 'Взрослая Мать', 'age' => 3]);
        $youngFather = $this->father(['name' => 'Юный Отец', 'age' => 0]);
        $adultFather = $this->father(['name' => 'Взрослый Отец', 'age' => 4]);

        $cats = resolve(CatIndexInterface::class);

        $mothers = $cats->parentOptions(Sex::Female);
        $fathers = $cats->parentOptions(Sex::Male);

        $this->assertArrayHasKey($adultMother->id, $mothers);
        $this->assertArrayNotHasKey($youngMother->id, $mothers);
        $this->assertArrayHasKey($adultFather->id, $fathers);
        $this->assertArrayNotHasKey($youngFather->id, $fathers);
    }
}
