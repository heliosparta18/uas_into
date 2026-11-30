<?php

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(LazilyRefreshDatabase::class);

it('denies unauthenticated requests to tasks endpoints', function () {
    $this->getJson('/api/tasks')->assertUnauthorized();
    $this->postJson('/api/tasks', [])->assertUnauthorized();
});

it('allows authenticated member to create a task with validation', function () {
    $member = User::factory()->create();
    Sanctum::actingAs($member, ['tasks:create', 'tasks:read']);

    $payload = [
        'title' => 'Menyusun Laporan Praktikum API',
        'description' => 'Menulis dokumentasi endpoint dan hasil pengujian.',
        'status' => TaskStatus::InProgress->value,
        'priority' => TaskPriority::High->value,
        'due_date' => now()->addDays(3)->toDateString(),
    ];

    $response = $this->postJson('/api/tasks', $payload);

    $response->assertCreated()
        ->assertJsonPath('data.title', $payload['title'])
        ->assertJsonPath('data.status', 'in_progress')
        ->assertJsonPath('data.priority', 'high')
        ->assertJsonPath('data.owner.id', $member->id);

    $this->assertDatabaseHas('tasks', [
        'user_id' => $member->id,
        'title' => $payload['title'],
        'status' => 'in_progress',
    ]);
});

it('validates task creation payload strictly', function () {
    $member = User::factory()->create();
    Sanctum::actingAs($member, ['tasks:create']);

    $this->postJson('/api/tasks', [
        'title' => 'Hi',
        'status' => 'unknown_status',
        'priority' => 'urgent',
        'due_date' => now()->subDay()->toDateString(),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'status', 'priority', 'due_date']);
});

it('scopes task listing to owner for members and supports filtering', function () {
    $member = User::factory()->create();
    $otherMember = User::factory()->create();

    Task::factory()->create([
        'user_id' => $member->id,
        'title' => 'Implementasi Sanctum',
        'status' => TaskStatus::Todo,
        'priority' => TaskPriority::High,
    ]);
    Task::factory()->create([
        'user_id' => $member->id,
        'title' => 'Setup Migration',
        'status' => TaskStatus::Done,
        'priority' => TaskPriority::Low,
    ]);
    Task::factory()->create([
        'user_id' => $otherMember->id,
        'title' => 'Task Milik Orang Lain',
    ]);

    Sanctum::actingAs($member, ['tasks:read']);

    $this->getJson('/api/tasks')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/tasks?status=todo&priority=high&search=Sanctum')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Implementasi Sanctum');
});

it('allows admin to view, update, and delete any user task', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $task = Task::factory()->create([
        'user_id' => $member->id,
        'status' => TaskStatus::Todo,
    ]);

    Sanctum::actingAs($admin, ['tasks:read', 'tasks:update', 'tasks:delete']);

    $this->getJson('/api/tasks')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/tasks/{$task->id}")->assertOk();

    $this->putJson("/api/tasks/{$task->id}", [
        'status' => TaskStatus::Done->value,
    ])->assertOk()
        ->assertJsonPath('data.status', 'done');

    expect($task->fresh()->completed_at)->not->toBeNull();

    $this->deleteJson("/api/tasks/{$task->id}")->assertOk();
    $this->assertModelMissing($task);
});

it('forbids member from viewing, updating, or deleting another user task', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $owner->id]);

    Sanctum::actingAs($intruder, ['tasks:read', 'tasks:update', 'tasks:delete']);

    $this->getJson("/api/tasks/{$task->id}")->assertForbidden();
    $this->putJson("/api/tasks/{$task->id}", ['title' => 'Diubah paksa'])->assertForbidden();
    $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();
});

it('enforces Sanctum token abilities on task endpoints', function () {
    $member = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $member->id]);

    Sanctum::actingAs($member, ['tasks:read']);

    $this->getJson('/api/tasks')->assertOk();
    $this->postJson('/api/tasks', ['title' => 'Tidak boleh'])->assertForbidden();
    $this->putJson("/api/tasks/{$task->id}", ['title' => 'Tidak boleh'])->assertForbidden();
    $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();
});

it('rejects invalid status transition from done back to todo', function () {
    $member = User::factory()->create();
    $task = Task::factory()->done()->create(['user_id' => $member->id]);

    Sanctum::actingAs($member, ['tasks:update']);

    $this->putJson("/api/tasks/{$task->id}", [
        'status' => TaskStatus::Todo->value,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);
});

it('returns 404 when accessing non-existent task', function () {
    $member = User::factory()->create();
    Sanctum::actingAs($member, ['tasks:read']);

    $this->getJson('/api/tasks/999999')->assertNotFound();
});
