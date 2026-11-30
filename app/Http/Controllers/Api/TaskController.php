<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTaskRequest;
use App\Http\Requests\Api\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    /**
     * List tasks visible to the authenticated user with optional filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Task::class);

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        $tasks = Task::query()
            ->with('user:id,name,email')
            ->visibleTo($request->user())
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->string('priority')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = $request->string('search')->toString();
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->latest('id')
            ->paginate($perPage);

        return TaskResource::collection($tasks);
    }

    /**
     * Store a newly created task owned by the authenticated user.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        Gate::authorize('create', Task::class);

        $data = $request->validated();
        $status = TaskStatus::tryFrom($data['status'] ?? TaskStatus::Todo->value) ?? TaskStatus::Todo;

        $task = Task::create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $status,
            'priority' => $data['priority'] ?? TaskPriority::Medium->value,
            'due_date' => $data['due_date'] ?? null,
            'completed_at' => $status === TaskStatus::Done ? now() : null,
        ]);

        $task->load('user:id,name,email');

        return (new TaskResource($task))
            ->additional(['message' => 'Task berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display a specific task.
     */
    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        $task->load('user:id,name,email');

        return new TaskResource($task);
    }

    /**
     * Update an existing task.
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validated();

        if (isset($data['status'])) {
            $nextStatus = TaskStatus::from($data['status']);

            if (! $task->status->canTransitionTo($nextStatus)) {
                throw ValidationException::withMessages([
                    'status' => ["Transisi status dari '{$task->status->value}' ke '{$nextStatus->value}' tidak diperbolehkan."],
                ]);
            }

            $data['completed_at'] = $nextStatus === TaskStatus::Done ? now() : null;
        }

        $task->update($data);
        $task->load('user:id,name,email');

        return (new TaskResource($task))
            ->additional(['message' => 'Task berhasil diperbarui.'])
            ->response();
    }

    /**
     * Delete a task.
     */
    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->json([
            'message' => 'Task berhasil dihapus.',
        ]);
    }
}
