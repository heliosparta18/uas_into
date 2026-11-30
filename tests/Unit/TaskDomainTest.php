<?php

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

it('detects overdue tasks accurately', function (?string $dueDate, TaskStatus $status, bool $expected) {
    $referenceDate = CarbonImmutable::parse('2026-11-30 12:00:00');
    $task = new Task([
        'due_date' => $dueDate,
        'status' => $status,
    ]);

    expect($task->isOverdue($referenceDate))->toBe($expected);
})->with([
    'yesterday and todo' => ['2026-11-29', TaskStatus::Todo, true],
    'yesterday and in_progress' => ['2026-11-29', TaskStatus::InProgress, true],
    'yesterday but done' => ['2026-11-29', TaskStatus::Done, false],
    'today and todo' => ['2026-11-30', TaskStatus::Todo, false],
    'tomorrow and todo' => ['2026-12-01', TaskStatus::Todo, false],
    'no due date' => [null, TaskStatus::Todo, false],
]);

it('validates allowed status transitions', function (TaskStatus $from, TaskStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    'todo to in_progress' => [TaskStatus::Todo, TaskStatus::InProgress, true],
    'todo to done' => [TaskStatus::Todo, TaskStatus::Done, true],
    'in_progress to todo' => [TaskStatus::InProgress, TaskStatus::Todo, true],
    'in_progress to done' => [TaskStatus::InProgress, TaskStatus::Done, true],
    'done to in_progress' => [TaskStatus::Done, TaskStatus::InProgress, true],
    'done to todo (forbidden)' => [TaskStatus::Done, TaskStatus::Todo, false],
]);

it('orders priority weights from low to high', function () {
    expect(TaskPriority::Low->weight())->toBeLessThan(TaskPriority::Medium->weight())
        ->and(TaskPriority::Medium->weight())->toBeLessThan(TaskPriority::High->weight());
});
