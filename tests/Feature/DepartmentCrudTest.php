<?php

use App\Models\Department;
use App\Models\Equipment;
use App\Models\User;

it('redirects guests away from department management', function () {
    $department = Department::factory()->create();

    $this->get(route('departments.index'))->assertRedirect(route('login'));
    $this->post(route('departments.store'), ['name' => 'Umum', 'is_active' => '1'])
        ->assertRedirect(route('login'));
    $this->put(route('departments.update', $department), [
        'name' => 'Teknologi',
        'is_active' => '1',
    ])->assertRedirect(route('login'));
});

it('forbids viewers from department management', function () {
    $department = Department::factory()->create();
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(route('departments.index'))->assertForbidden();
    $this->get(route('departments.create'))->assertForbidden();
    $this->post(route('departments.store'), ['name' => 'Umum', 'is_active' => '1'])
        ->assertForbidden();
    $this->get(route('departments.edit', $department))->assertForbidden();
    $this->put(route('departments.update', $department), [
        'name' => 'Teknologi',
        'is_active' => '1',
    ])->assertForbidden();

    $this->assertModelExists($department);
    $this->assertDatabaseMissing('departments', ['name' => 'Umum']);
});

it('lets admins create, rename, and deactivate departments', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('departments.index'))
        ->assertOk()
        ->assertSee(route('departments.create'));

    $this->post(route('departments.store'), [
        'name' => '  Administrasi  ',
        'is_active' => '1',
    ])
        ->assertRedirect(route('departments.index'))
        ->assertSessionHas('success');

    $department = Department::query()->where('name', 'Administrasi')->sole();

    $this->put(route('departments.update', $department), [
        'name' => 'Administrasi Umum',
        'is_active' => '0',
    ])
        ->assertRedirect(route('departments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('departments', [
        'id' => $department->id,
        'name' => 'Administrasi Umum',
        'is_active' => false,
    ]);
});

it('preserves user and equipment assignments when a department is deactivated', function () {
    $department = Department::factory()->create(['name' => 'Operasional']);
    $user = User::factory()->for($department)->create();
    $equipment = Equipment::factory()
        ->for($department)
        ->for($user, 'responsibleUser')
        ->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->put(route('departments.update', $department), [
        'name' => $department->name,
        'is_active' => '0',
    ])
        ->assertRedirect(route('departments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'department_id' => $department->id,
    ]);
    $this->assertDatabaseHas('equipment', [
        'id' => $equipment->id,
        'department_id' => $department->id,
        'responsible_user_id' => $user->id,
    ]);
});

it('rejects duplicate department names', function () {
    Department::factory()->create(['name' => 'Teknologi']);
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('departments.create'))
        ->post(route('departments.store'), [
            'name' => 'Teknologi',
            'is_active' => '1',
        ])
        ->assertRedirect(route('departments.create'))
        ->assertSessionHasErrors(['name' => 'Nama departemen sudah digunakan.']);

    $this->assertDatabaseCount('departments', 1);
});

it('shows department relationships and escapes names on the management page', function () {
    $department = Department::factory()->create([
        'name' => '<script>alert(1)</script>',
    ]);
    $user = User::factory()->for($department)->create();
    Equipment::factory()->for($department)->for($user, 'responsibleUser')->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('departments.index'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false)
        ->assertSee('1');
});
