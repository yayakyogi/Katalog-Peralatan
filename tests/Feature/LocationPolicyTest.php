<?php

use App\Models\Location;
use App\Models\User;
use App\Policies\LocationPolicy;

it('allows admins to manage locations', function () {
    $policy = new LocationPolicy;
    $admin = User::factory()->admin()->make();
    $location = Location::factory()->make();

    expect($policy->viewAny($admin))->toBeTrue()
        ->and($policy->create($admin))->toBeTrue()
        ->and($policy->update($admin, $location))->toBeTrue();
});

it('denies viewers location management access', function () {
    $policy = new LocationPolicy;
    $viewer = User::factory()->viewer()->make();
    $location = Location::factory()->make();

    expect($policy->viewAny($viewer))->toBeFalse()
        ->and($policy->create($viewer))->toBeFalse()
        ->and($policy->update($viewer, $location))->toBeFalse();
});
