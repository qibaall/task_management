<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\ExportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public auth routes
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected routes (require JWT authentication)
Route::middleware('auth:api')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });

    // Tasks
    Route::get('/tasks', [TaskController::class, 'index']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::get('/tasks/{id}', [TaskController::class, 'show']);
    Route::put('/tasks/{id}', [TaskController::class, 'update']);
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy']);
    Route::post('/tasks/bulk-status-update', [TaskController::class, 'bulkStatusUpdate']);

    // Task Attachments
    Route::get('/tasks/{id}/attachments', [AttachmentController::class, 'index']);
    Route::post('/tasks/{id}/attachments', [AttachmentController::class, 'store']);
    Route::post('/tasks/{id}/attachments/chunked', [AttachmentController::class, 'chunkedUpload']);

    // Attachment operations
    Route::get('/attachments/{id}/download', [AttachmentController::class, 'download']);
    Route::get('/attachments/{id}/stream', [AttachmentController::class, 'stream']);
    Route::get('/attachments/{id}/versions', [AttachmentController::class, 'versions']);
    Route::delete('/attachments/{id}', [AttachmentController::class, 'destroy']);

    // Task Comments
    Route::get('/tasks/{taskId}/comments', [TaskCommentController::class, 'index']);
    Route::post('/tasks/{taskId}/comments', [TaskCommentController::class, 'store']);
    Route::delete('/comments/{id}', [TaskCommentController::class, 'destroy']);

    // Exports
    Route::post('/export/csv', [ExportController::class, 'exportCsv']);
    Route::post('/export/pdf', [ExportController::class, 'exportPdf']);
    Route::get('/export/download/{filename}', [ExportController::class, 'downloadExport']);

    // Realtime typing broadcast
    Route::post('/realtime/typing', [\App\Http\Controllers\Api\RealtimeController::class, 'setTyping']);
});

// Realtime Stream (EventSource doesn't support custom headers easily, so we allow query token auth in controller)
Route::get('/realtime/stream', [\App\Http\Controllers\Api\RealtimeController::class, 'stream']);
