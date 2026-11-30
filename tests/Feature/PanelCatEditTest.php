<?php

namespace Tests\Feature;

use App\Domains\Cat\Enums\Sex;
use App\Domains\Cat\Filament\Resources\Cats\CatResource;
use App\Domains\Cat\Filament\Resources\Cats\Pages\EditCat;
use App\Domains\Cat\Models\Cat;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

class PanelCatEditTest extends CatTestCase
{
    public function test_cat_can_be_edited(): void
    {
        $cat = Cat::factory()->male()->create(['name' => 'Старое имя', 'age' => 2]);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $cat->id])
            ->fillForm([
                'name' => 'Новое имя',
                'sex' => Sex::Male->value,
                'age' => 3,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Изменения сохранены.');

        $this->assertDatabaseHas('cats', [
            'id' => $cat->id,
            'name' => 'Новое имя',
            'sex' => Sex::Male->value,
            'age' => 3,
        ]);
    }

    public function test_has_parents_radio_is_hidden_when_parents_are_known(): void
    {
        $mother = $this->mother();
        $father = $this->father();
        $kitten = $this->kitten($mother, [$father], ['name' => 'Котёнок']);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $kitten->id])
            ->assertFormFieldHidden('has_parents')
            ->assertFormFieldVisible('mother_id')
            ->assertFormFieldVisible('father_ids');
    }

    public function test_updating_only_the_name_keeps_parents(): void
    {
        $mother = $this->mother();
        $father = $this->father();
        $kitten = $this->kitten($mother, [$father], ['name' => 'Котёнок']);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $kitten->id])
            ->fillForm(['name' => 'Новое имя'])
            ->call('save')
            ->assertHasNoFormErrors();

        $kitten->refresh();

        $this->assertSame($mother->id, $kitten->mother_id);
        $this->assertSame([$father->id], $kitten->fathers->modelKeys());
    }

    public function test_has_parents_is_true_and_parents_are_filled_when_mother_and_fathers_exist(): void
    {
        $mother = $this->mother();
        $father = $this->father();
        $kitten = $this->kitten($mother, [$father], ['name' => 'Котёнок']);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $kitten->id])
            ->assertFormSet([
                'has_parents' => true,
                'mother_id' => $mother->id,
                'father_ids' => [$father->id],
            ])
            ->assertFormFieldVisible('mother_id')
            ->assertFormFieldVisible('father_ids');
    }

    public function test_has_parents_is_true_when_only_fathers_are_known(): void
    {
        $father = $this->father();
        $cat = Cat::factory()->male()->create(['name' => 'Только отец']);
        $cat->fathers()->attach($father->id);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $cat->id])
            ->assertFormSet(['has_parents' => true])
            ->assertFormFieldHidden('has_parents')
            ->assertFormFieldVisible('mother_id')
            ->assertFormFieldVisible('father_ids');
    }

    public function test_has_parents_is_false_when_no_parents_are_known(): void
    {
        $cat = Cat::factory()->male()->create(['name' => 'Без родителей']);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $cat->id])
            ->assertFormSet(['has_parents' => false])
            ->assertFormFieldVisible('has_parents')
            ->assertFormFieldHidden('mother_id')
            ->assertFormFieldHidden('father_ids');
    }

    public function test_cat_can_be_deleted_from_the_edit_page(): void
    {
        $cat = Cat::factory()->create(['name' => 'Удаляемая']);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $cat->id])
            ->callAction(DeleteAction::class)
            ->assertNotified('Кошка удалена.')
            ->assertRedirect(CatResource::getUrl('index'));

        $this->assertDatabaseMissing('cats', ['id' => $cat->id]);
    }

    public function test_mother_cannot_become_younger_than_the_parent_threshold(): void
    {
        $mother = $this->mother(['age' => 3]);
        $this->kitten($mother);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $mother->id])
            ->fillForm(['age' => 0])
            ->call('save')
            ->assertHasFormErrors(['age'])
            ->assertNotNotified();

        $this->assertDatabaseHas('cats', ['id' => $mother->id, 'age' => 3]);
    }

    public function test_mother_cannot_be_younger_than_her_child(): void
    {
        $mother = $this->mother(['age' => 1]);
        $this->kitten($mother, [], ['age' => 3]);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $mother->id])
            ->fillForm(['age' => 1])
            ->call('save')
            ->assertHasFormErrors(['age'])
            ->assertNotNotified();

        $this->assertDatabaseHas('cats', ['id' => $mother->id, 'age' => 1]);
    }

    public function test_cat_cannot_be_assigned_its_own_descendant_as_mother(): void
    {
        $grandmother = $this->mother(['name' => 'Бабушка', 'age' => 6]);
        $mother = $this->kitten($grandmother, [], ['name' => 'Мама', 'sex' => Sex::Female, 'age' => 4]);
        $daughter = $this->kitten($mother, [], ['name' => 'Дочь', 'sex' => Sex::Female, 'age' => 3]);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $grandmother->id])
            ->fillForm([
                'has_parents' => 1,
                'mother_id' => $daughter->id,
            ])
            ->call('save')
            ->assertHasFormErrors(['mother_id'])
            ->assertNotNotified();

        $this->assertDatabaseHas('cats', ['id' => $grandmother->id, 'mother_id' => null]);
    }

    public function test_mother_cannot_become_male_when_she_has_children(): void
    {
        $mother = $this->mother();
        $this->kitten($mother);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $mother->id])
            ->fillForm(['sex' => Sex::Male->value])
            ->call('save')
            ->assertHasFormErrors(['sex'])
            ->assertNotNotified();

        $this->assertDatabaseHas('cats', ['id' => $mother->id, 'sex' => Sex::Female->value]);
    }

    public function test_father_cannot_become_female_when_he_has_children(): void
    {
        $mother = $this->mother();
        $father = $this->father();
        $this->kitten($mother, [$father]);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $father->id])
            ->fillForm(['sex' => Sex::Female->value])
            ->call('save')
            ->assertHasFormErrors(['sex'])
            ->assertNotNotified();

        $this->assertDatabaseHas('cats', ['id' => $father->id, 'sex' => Sex::Male->value]);
    }

    public function test_cat_cannot_be_its_own_mother(): void
    {
        $cat = $this->mother(['age' => 3]);

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $cat->id])
            ->fillForm([
                'has_parents' => 1,
                'mother_id' => $cat->id,
            ])
            ->call('save')
            ->assertHasFormErrors(['mother_id'])
            ->assertNotNotified();

        $this->assertDatabaseHas('cats', ['id' => $cat->id, 'mother_id' => null]);
    }

    public function test_cat_cannot_be_its_own_father(): void
    {
        $cat = $this->father(['age' => 3]);
        $mother = $this->mother();

        $this->actingAs($this->admin());

        Livewire::test(EditCat::class, ['record' => $cat->id])
            ->fillForm([
                'has_parents' => 1,
                'mother_id' => $mother->id,
                'father_ids' => [$cat->id],
            ])
            ->call('save')
            ->assertHasFormErrors(['father_ids.0'])
            ->assertNotNotified();
    }
}
