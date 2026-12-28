<?php

use App\Models\Category;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\User;

it('stores an equipment department and matching responsible user', function () {
    $category = Category::factory()->create();
    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('equipment.store'), [
        'code' => 'EQ-ASSIGNED',
        'name' => 'Laptop',
        'category_id' => $category->id,
        'department_id' => $department->id,
        'responsible_user_id' => $user->id,
        'status' => 'available',
    ])->assertRedirect(route('equipment.index'));

    $this->assertDatabaseHas('equipment', [
        'code' => 'EQ-ASSIGNED',
        'department_id' => $department->id,
        'responsible_user_id' => $user->id,
    ]);
});

it('requires a department when a responsible user is selected', function () {
    $category = Category::factory()->create();
    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('equipment.create'))
        ->post(route('equipment.store'), [
            'code' => 'EQ-NO-DEPT',
            'name' => 'Laptop',
            'category_id' => $category->id,
            'responsible_user_id' => $user->id,
            'status' => 'available',
        ])
        ->assertRedirect(route('equipment.create'))
        ->assertSessionHasErrors([
            'department_id' => 'Departemen wajib dipilih jika penanggung jawab ditentukan.',
        ]);

    $this->assertDatabaseMissing('equipment', ['code' => 'EQ-NO-DEPT']);
});

it('rejects a responsible user from a different department on create', function () {
    $category = Category::factory()->create();
    $assetDepartment = Department::factory()->create();
    $userDepartment = Department::factory()->create();
    $user = User::factory()->for($userDepartment)->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('equipment.create'))
        ->post(route('equipment.store'), [
            'code' => 'EQ-WRONG-DEPT',
            'name' => 'Laptop',
            'category_id' => $category->id,
            'department_id' => $assetDepartment->id,
            'responsible_user_id' => $user->id,
            'status' => 'available',
        ])
        ->assertRedirect(route('equipment.create'))
        ->assertSessionHasErrors([
            'responsible_user_id' => 'Penanggung jawab harus berasal dari departemen yang dipilih.',
        ]);

    $this->assertDatabaseMissing('equipment', ['code' => 'EQ-WRONG-DEPT']);
});

it('rejects new assignments to an inactive department', function () {
    $category = Category::factory()->create();
    $department = Department::factory()->inactive()->create();
    $user = User::factory()->for($department)->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('equipment.create'))
        ->post(route('equipment.store'), [
            'code' => 'EQ-INACTIVE-DEPT',
            'name' => 'Laptop',
            'category_id' => $category->id,
            'department_id' => $department->id,
            'responsible_user_id' => $user->id,
            'status' => 'available',
        ])
        ->assertRedirect(route('equipment.create'))
        ->assertSessionHasErrors([
            'department_id' => 'Departemen yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
        ]);

    $this->assertDatabaseMissing('equipment', ['code' => 'EQ-INACTIVE-DEPT']);
});

it('rejects a responsible user from a different department on update', function () {
    $category = Category::factory()->create();
    $assetDepartment = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $currentUser = User::factory()->for($assetDepartment)->create();
    $otherUser = User::factory()->for($otherDepartment)->create();
    $equipment = Equipment::factory()
        ->for($category)
        ->for($assetDepartment)
        ->for($currentUser, 'responsibleUser')
        ->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('equipment.edit', $equipment))
        ->put(route('equipment.update', $equipment), [
            'code' => $equipment->code,
            'name' => $equipment->name,
            'category_id' => $category->id,
            'department_id' => $assetDepartment->id,
            'responsible_user_id' => $otherUser->id,
            'status' => 'available',
        ])
        ->assertRedirect(route('equipment.edit', $equipment))
        ->assertSessionHasErrors([
            'responsible_user_id' => 'Penanggung jawab harus berasal dari departemen yang dipilih.',
        ]);

    expect($equipment->fresh()->department_id)->toBe($assetDepartment->id)
        ->and($equipment->fresh()->responsible_user_id)->toBe($currentUser->id);
});

it('keeps an existing equipment assignment when its department is deactivated', function () {
    $category = Category::factory()->create();
    $department = Department::factory()->create(['name' => 'Operasional']);
    $user = User::factory()->for($department)->create(['email' => 'responsible@example.com']);
    $equipment = Equipment::factory()
        ->for($category)
        ->for($department)
        ->for($user, 'responsibleUser')
        ->create();
    $department->update(['is_active' => false]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('equipment.edit', $equipment))
        ->assertOk()
        ->assertSee('Operasional')
        ->assertSee('responsible@example.com');

    $this->put(route('equipment.update', $equipment), [
        'code' => $equipment->code,
        'name' => 'Nama Peralatan Diperbarui',
        'category_id' => $category->id,
        'department_id' => $department->id,
        'responsible_user_id' => $user->id,
        'status' => 'available',
    ])
        ->assertRedirect(route('equipment.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('equipment', [
        'id' => $equipment->id,
        'department_id' => $department->id,
        'responsible_user_id' => $user->id,
        'name' => 'Nama Peralatan Diperbarui',
    ]);
});

it('does not allow replacing the responsible user within a deactivated department', function () {
    $category = Category::factory()->create();
    $department = Department::factory()->create();
    $currentUser = User::factory()->for($department)->create();
    $otherUser = User::factory()->for($department)->create();
    $equipment = Equipment::factory()
        ->for($category)
        ->for($department)
        ->for($currentUser, 'responsibleUser')
        ->create();
    $department->update(['is_active' => false]);
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('equipment.edit', $equipment))
        ->put(route('equipment.update', $equipment), [
            'code' => $equipment->code,
            'name' => $equipment->name,
            'category_id' => $category->id,
            'department_id' => $department->id,
            'responsible_user_id' => $otherUser->id,
            'status' => 'available',
        ])
        ->assertRedirect(route('equipment.edit', $equipment))
        ->assertSessionHasErrors([
            'responsible_user_id' => 'Departemen nonaktif. Aktifkan kembali sebelum mengganti penanggung jawab.',
        ]);

    $this->assertDatabaseHas('equipment', [
        'id' => $equipment->id,
        'responsible_user_id' => $currentUser->id,
    ]);
});

it('allows department-only and fully unassigned equipment', function () {
    $category = Category::factory()->create();
    $department = Department::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('equipment.store'), [
        'code' => 'EQ-DEPT-ONLY',
        'name' => 'Lemari Arsip',
        'category_id' => $category->id,
        'department_id' => $department->id,
        'status' => 'available',
    ])->assertRedirect(route('equipment.index'));

    $this->post(route('equipment.store'), [
        'code' => 'EQ-UNASSIGNED',
        'name' => 'Kursi',
        'category_id' => $category->id,
        'status' => 'available',
    ])->assertRedirect(route('equipment.index'));

    $this->assertDatabaseHas('equipment', [
        'code' => 'EQ-DEPT-ONLY',
        'department_id' => $department->id,
        'responsible_user_id' => null,
    ]);
    $this->assertDatabaseHas('equipment', [
        'code' => 'EQ-UNASSIGNED',
        'department_id' => null,
        'responsible_user_id' => null,
    ]);
});

it('clears the department and responsible user when equipment is unassigned', function () {
    $category = Category::factory()->create();
    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();
    $equipment = Equipment::factory()
        ->for($category)
        ->for($department)
        ->for($user, 'responsibleUser')
        ->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->put(route('equipment.update', $equipment), [
        'code' => $equipment->code,
        'name' => $equipment->name,
        'category_id' => $category->id,
        'department_id' => null,
        'responsible_user_id' => null,
        'status' => 'available',
    ])->assertRedirect(route('equipment.index'));

    $this->assertDatabaseHas('equipment', [
        'id' => $equipment->id,
        'department_id' => null,
        'responsible_user_id' => null,
    ]);
});

it('shows only users with an active department in the assignment options', function () {
    $category = Category::factory()->create();
    $activeDepartment = Department::factory()->create();
    $inactiveDepartment = Department::factory()->inactive()->create();
    User::factory()->for($activeDepartment)->create(['email' => 'active@example.com']);
    User::factory()->for($inactiveDepartment)->create(['email' => 'inactive@example.com']);
    User::factory()->create(['email' => 'no-department@example.com']);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('equipment.create'))
        ->assertOk()
        ->assertSee('department_id')
        ->assertSee('responsible_user_id')
        ->assertSee('active@example.com')
        ->assertDontSee('inactive@example.com')
        ->assertDontSee('no-department@example.com');
});
