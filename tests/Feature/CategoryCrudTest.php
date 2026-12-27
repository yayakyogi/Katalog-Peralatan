<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;

it('redirects guests to login before category routes', function () {
    $category = Category::factory()->create();

    $this->get(route('categories.index'))->assertRedirect(route('login'));
    $this->post(route('categories.store'), ['name' => 'Aksesoris'])->assertRedirect(route('login'));
    $this->put(route('categories.update', $category), ['name' => 'Perangkat IT'])->assertRedirect(route('login'));
    $this->delete(route('categories.destroy', $category))->assertRedirect(route('login'));
});

it('forbids viewers from all category management routes', function () {
    $category = Category::factory()->create();
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(route('categories.index'))->assertForbidden();
    $this->get(route('categories.create'))->assertForbidden();
    $this->post(route('categories.store'), ['name' => 'Aksesoris'])->assertForbidden();
    $this->get(route('categories.edit', $category))->assertForbidden();
    $this->put(route('categories.update', $category), ['name' => 'Perangkat IT'])->assertForbidden();
    $this->delete(route('categories.destroy', $category))->assertForbidden();

    $this->assertModelExists($category);
    $this->assertDatabaseMissing('categories', ['name' => 'Aksesoris']);
});

it('shows categories and lets admins open the create form', function () {
    $category = Category::factory()->create(['name' => 'Elektronik']);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('categories.index'))
        ->assertOk()
        ->assertSee('Elektronik')
        ->assertSee(route('categories.create'));

    $this->get(route('categories.create'))
        ->assertOk()
        ->assertSee('Tambah Kategori');
});

it('creates categories after trimming the name', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('categories.store'), ['name' => '  Aksesoris  '])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('categories', ['name' => 'Aksesoris']);
});

it('requires a category name and enforces the maximum length', function (array $payload, string $message) {
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('categories.create'))
        ->post(route('categories.store'), $payload)
        ->assertRedirect(route('categories.create'))
        ->assertSessionHasErrors(['name' => $message]);
})->with([
    'required name' => [[], 'Nama kategori wajib diisi.'],
    'maximum length' => [['name' => str_repeat('a', 101)], 'Nama kategori maksimal 100 karakter.'],
]);

it('rejects duplicate category names when creating', function () {
    Category::factory()->create(['name' => 'Elektronik']);
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('categories.create'))
        ->post(route('categories.store'), ['name' => 'Elektronik'])
        ->assertRedirect(route('categories.create'))
        ->assertSessionHasErrors(['name' => 'Nama kategori sudah digunakan.']);

    $this->assertDatabaseCount('categories', 1);
});

it('updates a category while allowing its existing name', function () {
    $category = Category::factory()->create(['name' => 'Elektronik']);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('categories.edit', $category))
        ->assertOk()
        ->assertSee('Elektronik');

    $this->put(route('categories.update', $category), ['name' => 'Elektronik'])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success');

    expect($category->fresh()->name)->toBe('Elektronik');
});

it('renames a category', function () {
    $category = Category::factory()->create(['name' => 'Elektronik']);
    $this->actingAs(User::factory()->admin()->create());

    $this->put(route('categories.update', $category), ['name' => '  Perangkat IT  '])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success');

    expect($category->fresh()->name)->toBe('Perangkat IT');
});

it('rejects a category name already used by another category when updating', function () {
    $category = Category::factory()->create(['name' => 'Elektronik']);
    Category::factory()->create(['name' => 'Furnitur']);
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('categories.edit', $category))
        ->put(route('categories.update', $category), ['name' => 'Furnitur'])
        ->assertRedirect(route('categories.edit', $category))
        ->assertSessionHasErrors(['name' => 'Nama kategori sudah digunakan.']);

    expect($category->fresh()->name)->toBe('Elektronik');
});

it('deletes an unused category', function () {
    $category = Category::factory()->create(['name' => 'Aksesoris']);
    $this->actingAs(User::factory()->admin()->create());

    $this->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success');

    $this->assertModelMissing($category);
});

it('blocks deleting a category that is assigned to equipment', function () {
    $category = Category::factory()->create();
    Equipment::factory()->for($category)->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh peralatan.');

    $this->assertModelExists($category);
    $this->assertDatabaseHas('equipment', ['category_id' => $category->id]);
});

it('escapes category names in the management page', function () {
    Category::factory()->create(['name' => '<script>alert(1)</script>']);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('categories.index'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});
