<?php

use App\Models\Department;
use App\Models\User;
use App\Policies\DepartmentPolicy;

it('allows admins to manage departments', function () {
    $policy = new DepartmentPolicy;
    $admin = User::factory()->admin()->make();
    $department = Department::factory()->make();

    expect($policy->viewAny($admin))->toBeTrue()
        ->and($policy->create($admin))->toBeTrue()
        ->and($policy->update($admin, $department))->toBeTrue();
});

it('denies viewers department management access', function () {
    $policy = new DepartmentPolicy;
    $viewer = User::factory()->viewer()->make();
    $department = Department::factory()->make();

    expect($policy->viewAny($viewer))->toBeFalse()
        ->and($policy->create($viewer))->toBeFalse()
        ->and($policy->update($viewer, $department))->toBeFalse();
});
