<?php

use App\Models\User;
use App\Policies\UserPolicy;

it('allows admins to view users and update their department assignments', function () {
    $policy = new UserPolicy;
    $admin = User::factory()->admin()->make();
    $managedUser = User::factory()->make();

    expect($policy->viewAny($admin))->toBeTrue()
        ->and($policy->updateDepartment($admin, $managedUser))->toBeTrue();
});

it('denies viewers access to user department management', function () {
    $policy = new UserPolicy;
    $viewer = User::factory()->viewer()->make();
    $managedUser = User::factory()->make();

    expect($policy->viewAny($viewer))->toBeFalse()
        ->and($policy->updateDepartment($viewer, $managedUser))->toBeFalse();
});
