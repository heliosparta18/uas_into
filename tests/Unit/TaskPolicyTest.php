<?php

use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;

it('allows owner to view, update, and delete their own task', function () {
    $policy = new TaskPolicy;
    $owner = new User(['role' => User::ROLE_MEMBER]);
    $owner->id = 10;

    $task = new Task(['user_id' => 10]);

    expect($policy->viewAny($owner))->toBeTrue()
        ->and($policy->create($owner))->toBeTrue()
        ->and($policy->view($owner, $task))->toBeTrue()
        ->and($policy->update($owner, $task))->toBeTrue()
        ->and($policy->delete($owner, $task))->toBeTrue();
});

it('denies non-owner member from viewing, updating, or deleting another user task', function () {
    $policy = new TaskPolicy;
    $otherUser = new User(['role' => User::ROLE_MEMBER]);
    $otherUser->id = 20;

    $task = new Task(['user_id' => 10]);

    expect($policy->view($otherUser, $task))->toBeFalse()
        ->and($policy->update($otherUser, $task))->toBeFalse()
        ->and($policy->delete($otherUser, $task))->toBeFalse();
});

it('allows admin to view, update, and delete any task', function () {
    $policy = new TaskPolicy;
    $admin = new User(['role' => User::ROLE_ADMIN]);
    $admin->id = 99;

    $task = new Task(['user_id' => 10]);

    expect($policy->view($admin, $task))->toBeTrue()
        ->and($policy->update($admin, $task))->toBeTrue()
        ->and($policy->delete($admin, $task))->toBeTrue();
});
