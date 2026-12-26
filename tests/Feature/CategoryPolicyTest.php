<?php

use App\Models\Category;
use App\Models\User;
use App\Policies\CategoryPolicy;

it('allows admins to manage categories', function () {
    $policy = new CategoryPolicy;
    $admin = User::factory()->admin()->make();
    $category = Category::factory()->make();

    expect($policy->viewAny($admin))->toBeTrue()
        ->and($policy->create($admin))->toBeTrue()
        ->and($policy->update($admin, $category))->toBeTrue()
        ->and($policy->delete($admin, $category))->toBeTrue();
});

it('denies viewers category management access', function () {
    $policy = new CategoryPolicy;
    $viewer = User::factory()->viewer()->make();
    $category = Category::factory()->make();

    expect($policy->viewAny($viewer))->toBeFalse()
        ->and($policy->create($viewer))->toBeFalse()
        ->and($policy->update($viewer, $category))->toBeFalse()
        ->and($policy->delete($viewer, $category))->toBeFalse();
});
