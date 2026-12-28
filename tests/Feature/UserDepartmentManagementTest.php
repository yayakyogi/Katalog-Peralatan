<?php

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\User;

it('redirects guests away from user department management', function () {
    $user = User::factory()->create();

    $this->get(route('users.departments.index'))->assertRedirect(route('login'));
    $this->get(route('users.department.edit', $user))->assertRedirect(route('login'));
    $this->put(route('users.department.update', $user), ['department_id' => null])
        ->assertRedirect(route('login'));
});

it('forbids viewers from managing user departments', function () {
    $user = User::factory()->create();
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(route('users.departments.index'))->assertForbidden();
    $this->get(route('users.department.edit', $user))->assertForbidden();
    $this->put(route('users.department.update', $user), ['department_id' => null])
        ->assertForbidden();
});

it('lets admins assign and clear a user department', function () {
    $department = Department::factory()->create(['name' => 'Administrasi']);
    $user = User::factory()->create(['name' => 'Rina Contoh']);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('users.departments.index'))
        ->assertOk()
        ->assertSee('Rina Contoh')
        ->assertSee('Belum ditentukan')
        ->assertSee(route('users.department.edit', $user));

    $this->get(route('users.department.edit', $user))
        ->assertOk()
        ->assertSee('Administrasi');

    $this->put(route('users.department.update', $user), [
        'department_id' => $department->id,
    ])
        ->assertRedirect(route('users.departments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'department_id' => $department->id,
    ]);

    $this->put(route('users.department.update', $user), ['department_id' => null])
        ->assertRedirect(route('users.departments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'department_id' => null,
    ]);
});

it('rejects unknown and inactive departments', function () {
    $inactiveDepartment = Department::factory()->inactive()->create();
    $user = User::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('users.department.edit', $user))
        ->put(route('users.department.update', $user), ['department_id' => 999999])
        ->assertRedirect(route('users.department.edit', $user))
        ->assertSessionHasErrors([
            'department_id' => 'Departemen yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
        ]);

    $this->from(route('users.department.edit', $user))
        ->put(route('users.department.update', $user), ['department_id' => $inactiveDepartment->id])
        ->assertRedirect(route('users.department.edit', $user))
        ->assertSessionHasErrors([
            'department_id' => 'Departemen yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
        ]);

    expect($user->fresh()->department_id)->toBeNull();
});

it('does not change user roles through the department form', function () {
    $department = Department::factory()->create();
    $user = User::factory()->viewer()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->put(route('users.department.update', $user), [
        'department_id' => $department->id,
        'role' => UserRole::Admin->value,
    ])->assertRedirect(route('users.departments.index'));

    expect($user->fresh()->role)->toBe(UserRole::Viewer);
});

it('blocks changing department while a user is responsible for equipment', function () {
    $currentDepartment = Department::factory()->create();
    $newDepartment = Department::factory()->create();
    $user = User::factory()->for($currentDepartment)->create();
    Equipment::factory()
        ->for($currentDepartment)
        ->for($user, 'responsibleUser')
        ->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('users.department.edit', $user))
        ->put(route('users.department.update', $user), [
            'department_id' => $newDepartment->id,
        ])
        ->assertRedirect(route('users.department.edit', $user))
        ->assertSessionHasErrors([
            'department_id' => 'Departemen tidak dapat diubah sebelum peralatan yang menjadi tanggung jawab pengguna ditetapkan ulang.',
        ]);

    expect($user->fresh()->department_id)->toBe($currentDepartment->id);
});

it('allows keeping a department while the user is responsible for equipment', function () {
    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();
    Equipment::factory()
        ->for($department)
        ->for($user, 'responsibleUser')
        ->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->put(route('users.department.update', $user), [
        'department_id' => $department->id,
    ])
        ->assertRedirect(route('users.departments.index'))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->department_id)->toBe($department->id);
});

it('allows keeping an assigned inactive department', function () {
    $department = Department::factory()->inactive()->create(['name' => 'Operasional']);
    $user = User::factory()->for($department)->create();
    Equipment::factory()
        ->for($department)
        ->for($user, 'responsibleUser')
        ->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('users.department.edit', $user))
        ->assertOk()
        ->assertSee('Operasional');

    $this->put(route('users.department.update', $user), [
        'department_id' => $department->id,
    ])
        ->assertRedirect(route('users.departments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'department_id' => $department->id,
    ]);
});

it('escapes user and department names in department management views', function () {
    $department = Department::factory()->create(['name' => '<script>alert(1)</script>']);
    $user = User::factory()->for($department)->create([
        'name' => '<img src=x onerror=alert(1)>',
    ]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('users.departments.index'))
        ->assertOk()
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', escape: false)
        ->assertDontSee('<img src=x onerror=alert(1)>', escape: false);

    $this->get(route('users.department.edit', $user))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});
