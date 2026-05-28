<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Jobs\SendTaskAssignedNotification;
use App\Jobs\BulkTaskStatusUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class TaskController extends Controller
{
    /**
     * GET /api/tasks
     * List tasks with pagination, filtering, and sorting.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id() ?: 0;
        $cacheKey = 'tasks_list_' . $userId . '_' . md5(json_encode($request->all()));

        $response = Cache::remember($cacheKey, 60, function () use ($request) {
            $query = Task::with(['assignedUser:id,name,email', 'creator:id,name,email']);

            // Filtering
            if ($request->has('status')) {
                $query->status($request->status);
            }

            if ($request->has('priority')) {
                $query->priority($request->priority);
            }

            if ($request->has('assigned_to')) {
                $query->assignedTo($request->assigned_to);
            }

            if ($request->has('created_by')) {
                $query->where('created_by', $request->created_by);
            }

            if ($request->has('search')) {
                $query->search($request->search);
            }

            if ($request->has('due_date_from')) {
                $query->where('due_date', '>=', $request->due_date_from);
            }

            if ($request->has('due_date_to')) {
                $query->where('due_date', '<=', $request->due_date_to);
            }

            // Sorting
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $allowedSorts = ['title', 'status', 'priority', 'due_date', 'created_at', 'updated_at'];

            if (in_array($sortBy, $allowedSorts)) {
                $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
            }

            // Pagination
            $perPage = min($request->get('per_page', 15), 100);
            $tasks = $query->paginate($perPage);

            return [
                'success' => true,
                'data' => $tasks->items(),
                'meta' => [
                    'current_page' => $tasks->currentPage(),
                    'last_page' => $tasks->lastPage(),
                    'per_page' => $tasks->perPage(),
                    'total' => $tasks->total(),
                    'from' => $tasks->firstItem(),
                    'to' => $tasks->lastItem(),
                ],
            ];
        });

        // Track cache keys to invalidate later
        $userKeys = Cache::get("user_cache_keys_{$userId}", []);
        if (!in_array($cacheKey, $userKeys)) {
            $userKeys[] = $cacheKey;
            Cache::put("user_cache_keys_{$userId}", $userKeys, 3600);
        }

        return response()->json($response);
    }

    /**
     * POST /api/tasks
     * Create new task.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:pending,in_progress,completed,cancelled',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'assigned_user_id' => 'nullable|exists:users,id',
            'due_date' => 'nullable|date|after_or_equal:today',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $task = Task::create([
            'title' => $request->title,
            'description' => $request->description,
            'status' => $request->status ?? 'pending',
            'priority' => $request->priority ?? 'medium',
            'assigned_user_id' => $request->assigned_user_id,
            'created_by' => auth()->id(),
            'due_date' => $request->due_date,
        ]);

        // Dispatch notification if task is assigned
        if ($task->assigned_user_id) {
            SendTaskAssignedNotification::dispatch($task);
        }

        $this->clearTaskCache();

        $task->load(['assignedUser:id,name,email', 'creator:id,name,email']);

        return response()->json([
            'success' => true,
            'message' => 'Task created successfully',
            'data' => $task,
        ], 201);
    }

    /**
     * GET /api/tasks/{id}
     * Get single task details.
     */
    public function show(int $id): JsonResponse
    {
        $task = Task::with([
            'assignedUser:id,name,email',
            'creator:id,name,email',
            'attachments',
            'comments.user:id,name,email',
        ])->find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $task,
        ]);
    }

    /**
     * PUT /api/tasks/{id}
     * Update task.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'sometimes|in:pending,in_progress,completed,cancelled',
            'priority' => 'sometimes|in:low,medium,high,urgent',
            'assigned_user_id' => 'nullable|exists:users,id',
            'due_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $oldAssignedUserId = $task->assigned_user_id;
        $task->update($request->only([
            'title', 'description', 'status', 'priority', 'assigned_user_id', 'due_date',
        ]));

        // Dispatch notification if assigned user changed
        if ($request->has('assigned_user_id') &&
            $request->assigned_user_id != $oldAssignedUserId &&
            $request->assigned_user_id !== null) {
            SendTaskAssignedNotification::dispatch($task->fresh());
        }

        $this->clearTaskCache();

        $task->load(['assignedUser:id,name,email', 'creator:id,name,email']);

        return response()->json([
            'success' => true,
            'message' => 'Task updated successfully',
            'data' => $task,
        ]);
    }

    /**
     * DELETE /api/tasks/{id}
     * Delete task.
     */
    public function destroy(int $id): JsonResponse
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }

        // Only allow the creator or admin to delete
        $user = auth()->user();
        if ($task->created_by !== $user->id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this task',
            ], 403);
        }

        $task->delete();

        $this->clearTaskCache();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully',
        ]);
    }

    /**
     * POST /api/tasks/bulk-status-update
     * Bulk update task statuses.
     */
    public function bulkStatusUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'exists:tasks,id',
            'status' => 'required|in:pending,in_progress,completed,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Dispatch bulk update as a background job
        BulkTaskStatusUpdate::dispatch(
            $request->task_ids,
            $request->status,
            auth()->id()
        );

        $this->clearTaskCache();

        return response()->json([
            'success' => true,
            'message' => 'Bulk status update queued. ' . count($request->task_ids) . ' tasks will be updated.',
        ]);
    }

    /**
     * Clear the caching keys for the current user.
     */
    private function clearTaskCache()
    {
        $userId = auth()->id() ?: 0;
        $userKeys = Cache::get("user_cache_keys_{$userId}", []);
        foreach ($userKeys as $key) {
            Cache::forget($key);
        }
        Cache::forget("user_cache_keys_{$userId}");
    }
}
