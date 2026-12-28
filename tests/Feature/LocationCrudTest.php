<?php

use App\Models\Location;
use App\Models\User;

it('redirects guests away from location management', function () {
    $location = Location::factory()->create();

    $this->get(route('locations.index'))->assertRedirect(route('login'));
    $this->post(route('locations.store'), ['name' => 'Gudang', 'is_active' => '1'])
        ->assertRedirect(route('login'));
    $this->put(route('locations.update', $location), [
        'name' => 'Ruang 203',
        'is_active' => '1',
    ])->assertRedirect(route('login'));
});

it('forbids viewers from location management', function () {
    $location = Location::factory()->create();
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(route('locations.index'))->assertForbidden();
    $this->get(route('locations.create'))->assertForbidden();
    $this->post(route('locations.store'), ['name' => 'Gudang', 'is_active' => '1'])
        ->assertForbidden();
    $this->get(route('locations.edit', $location))->assertForbidden();
    $this->put(route('locations.update', $location), [
        'name' => 'Ruang 203',
        'is_active' => '1',
    ])->assertForbidden();

    $this->assertModelExists($location);
    $this->assertDatabaseMissing('locations', ['name' => 'Gudang']);
});

it('lets admins create, rename, and deactivate locations', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('locations.index'))
        ->assertOk()
        ->assertSee(route('locations.create'));

    $this->post(route('locations.store'), [
        'name' => '  Gudang Utama  ',
        'is_active' => '1',
    ])
        ->assertRedirect(route('locations.index'))
        ->assertSessionHas('success');

    $location = Location::query()->where('name', 'Gudang Utama')->sole();

    $this->put(route('locations.update', $location), [
        'name' => 'Gudang Peralatan',
        'is_active' => '0',
    ])
        ->assertRedirect(route('locations.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('locations', [
        'id' => $location->id,
        'name' => 'Gudang Peralatan',
        'is_active' => false,
    ]);
});

it('rejects duplicate location names', function () {
    Location::factory()->create(['name' => 'Gudang']);
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('locations.create'))
        ->post(route('locations.store'), [
            'name' => 'Gudang',
            'is_active' => '1',
        ])
        ->assertRedirect(route('locations.create'))
        ->assertSessionHasErrors(['name' => 'Nama lokasi sudah digunakan.']);

    $this->assertDatabaseCount('locations', 1);
});

it('escapes location names on the management page', function () {
    Location::factory()->create(['name' => '<script>alert(1)</script>']);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('locations.index'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});
