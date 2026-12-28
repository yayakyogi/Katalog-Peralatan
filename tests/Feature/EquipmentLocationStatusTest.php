<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;

it('lets admins assign locations and change directly between valid statuses', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->create(['name' => 'Ruang 203']);
    $equipment = Equipment::factory()->for($category)->create([
        'code' => 'EQ-STATUS',
        'status' => 'available',
    ]);
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('equipment.store'), [
        'code' => 'EQ-LOST',
        'name' => 'Kamera',
        'category_id' => $category->id,
        'location_id' => $location->id,
        'status' => 'lost',
    ])
        ->assertRedirect(route('equipment.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('equipment', [
        'code' => 'EQ-LOST',
        'location_id' => $location->id,
        'status' => 'lost',
    ]);

    $this->put(route('equipment.update', $equipment), [
        'code' => $equipment->code,
        'name' => $equipment->name,
        'category_id' => $category->id,
        'status' => 'broken',
    ])
        ->assertRedirect(route('equipment.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('equipment', [
        'id' => $equipment->id,
        'status' => 'broken',
    ]);
});

it('rejects values outside the supported equipment statuses', function () {
    $category = Category::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('equipment.create'))
        ->post(route('equipment.store'), [
            'code' => 'EQ-BAD-STATUS',
            'name' => 'Peralatan',
            'category_id' => $category->id,
            'status' => 'in-transit',
        ])
        ->assertRedirect(route('equipment.create'))
        ->assertSessionHasErrors([
            'status' => 'Status peralatan yang dipilih tidak valid.',
        ]);

    $this->assertDatabaseMissing('equipment', ['code' => 'EQ-BAD-STATUS']);
});

it('rejects inactive locations for new assignments', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->inactive()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('equipment.create'))
        ->post(route('equipment.store'), [
            'code' => 'EQ-INACTIVE-LOCATION',
            'name' => 'Peralatan',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'status' => 'available',
        ])
        ->assertRedirect(route('equipment.create'))
        ->assertSessionHasErrors([
            'location_id' => 'Lokasi yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
        ]);

    $this->assertDatabaseMissing('equipment', ['code' => 'EQ-INACTIVE-LOCATION']);
});

it('keeps an existing equipment location when that location is deactivated', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->create(['name' => 'Ruang Lama']);
    $equipment = Equipment::factory()
        ->for($category)
        ->for($location)
        ->create();
    $location->update(['is_active' => false]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('equipment.edit', $equipment))
        ->assertOk()
        ->assertSee('Ruang Lama')
        ->assertSee('nonaktif — lokasi saat ini');

    $this->put(route('equipment.update', $equipment), [
        'code' => $equipment->code,
        'name' => 'Peralatan Diperbarui',
        'category_id' => $category->id,
        'location_id' => $location->id,
        'status' => 'maintenance',
    ])
        ->assertRedirect(route('equipment.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('equipment', [
        'id' => $equipment->id,
        'location_id' => $location->id,
        'status' => 'maintenance',
    ]);
});

it('allows clearing an existing equipment location', function () {
    $category = Category::factory()->create();
    $location = Location::factory()->create();
    $equipment = Equipment::factory()
        ->for($category)
        ->for($location)
        ->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->put(route('equipment.update', $equipment), [
        'code' => $equipment->code,
        'name' => $equipment->name,
        'category_id' => $category->id,
        'location_id' => null,
        'status' => 'available',
    ])
        ->assertRedirect(route('equipment.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('equipment', [
        'id' => $equipment->id,
        'location_id' => null,
    ]);
});

it('renders location, department, responsible-user, and status filter controls', function () {
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(route('equipment.index'))
        ->assertOk()
        ->assertSee('filter-location')
        ->assertSee('filter-department')
        ->assertSee('filter-responsible-user')
        ->assertSee('filter-status');
});
