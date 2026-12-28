<?php

use App\Models\Department;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\QueryException;

it('associates users and equipment with their departments and responsible user', function () {
    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();
    $equipment = Equipment::factory()
        ->for($department)
        ->for($user, 'responsibleUser')
        ->create();

    expect($user->department->id)->toBe($department->id)
        ->and($department->users()->sole()->id)->toBe($user->id)
        ->and($equipment->department->id)->toBe($department->id)
        ->and($equipment->responsibleUser->id)->toBe($user->id)
        ->and($user->responsibleEquipment()->sole()->id)->toBe($equipment->id)
        ->and($department->equipment()->sole()->id)->toBe($equipment->id);
});

it('allows users and equipment to have no department or responsible user', function () {
    $user = User::factory()->create();
    $equipment = Equipment::factory()->create();

    expect($user->department)->toBeNull();
    expect($equipment->department)->toBeNull();
    expect($equipment->responsibleUser)->toBeNull();
});

it('prevents deleting departments and users referenced by assignments', function () {
    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();

    Equipment::factory()
        ->for($department)
        ->for($user, 'responsibleUser')
        ->create();

    expect(fn () => $department->delete())->toThrow(QueryException::class);
    expect(fn () => $user->delete())->toThrow(QueryException::class);
});
