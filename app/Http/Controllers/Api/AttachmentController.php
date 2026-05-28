<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Jobs\ProcessFileUpload;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttachmentController extends Controller
{
    protected FileUploadService $fileUploadService;

    public function __construct(FileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * POST /api/tasks/{id}/attachments
     * Upload file attachment to a task.
     */
    public function store(Request $request, int $taskId): JsonResponse
    {
        $task = Task::find($taskId);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:51200', // 50MB max
            'version_group' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $file = $request->file('file');

        // Validate file type
        $allowedMimeTypes = [
            // Images
            'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml',
            // Documents
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            // Text
            'text/plain', 'text/csv',
            // Archives
            'application/zip', 'application/x-rar-compressed',
            // Videos
            'video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo',
        ];

        if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
            return response()->json([
                'success' => false,
                'message' => 'File type not allowed. Supported types: images, documents, videos, text, archives.',
            ], 422);
        }

        try {
            $attachment = $this->fileUploadService->uploadFile($file, $task, $request->version_group);

            // Dispatch background job for file processing (thumbnail generation, virus scan)
            ProcessFileUpload::dispatch($attachment);

            return response()->json([
                'success' => true,
                'message' => 'File uploaded successfully',
                'data' => $attachment,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'File upload failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/tasks/{id}/attachments/chunked
     * Handle chunked file upload for large files (>50MB).
     */
    public function chunkedUpload(Request $request, int $taskId): JsonResponse
    {
        $task = Task::find($taskId);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'chunk' => 'required|file',
            'chunk_number' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1',
            'file_name' => 'required|string|max:255',
            'upload_id' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = $this->fileUploadService->handleChunkedUpload(
                $request->file('chunk'),
                $request->chunk_number,
                $request->total_chunks,
                $request->file_name,
                $request->upload_id,
                $task
            );

            return response()->json([
                'success' => true,
                'message' => $result['completed'] ? 'File upload completed' : 'Chunk uploaded successfully',
                'data' => $result,
            ], $result['completed'] ? 201 : 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Chunk upload failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/attachments/{id}/download
     * Download attachment.
     */
    public function download(int $id)
    {
        $attachment = TaskAttachment::find($id);

        if (!$attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment not found',
            ], 404);
        }

        $filePath = storage_path('app/' . $attachment->file_path);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File not found on disk',
            ], 404);
        }

        return response()->download(
            $filePath,
            $attachment->original_name ?? $attachment->file_name,
            ['Content-Type' => $attachment->mime_type]
        );
    }

    /**
     * DELETE /api/attachments/{id}
     * Delete attachment.
     */
    public function destroy(int $id): JsonResponse
    {
        $attachment = TaskAttachment::find($id);

        if (!$attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment not found',
            ], 404);
        }

        // Delete file from storage
        Storage::delete($attachment->file_path);

        // Delete thumbnail if exists
        $thumbnailPath = $attachment->getThumbnailPath();
        if ($thumbnailPath) {
            Storage::delete($thumbnailPath);
        }

        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attachment deleted successfully',
        ]);
    }

    /**
     * GET /api/tasks/{id}/attachments
     * List all attachments for a task.
     */
    public function index(int $taskId): JsonResponse
    {
        $task = Task::find($taskId);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }

        $attachments = $task->attachments()
            ->where('is_latest', true)
            ->orderBy('uploaded_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $attachments,
        ]);
    }

    /**
     * GET /api/attachments/{id}/versions
     * Get all versions of an attachment.
     */
    public function versions(int $id): JsonResponse
    {
        $attachment = TaskAttachment::find($id);

        if (!$attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment not found',
            ], 404);
        }

        if (!$attachment->version_group) {
            return response()->json([
                'success' => true,
                'data' => [$attachment],
            ]);
        }

        $versions = TaskAttachment::where('version_group', $attachment->version_group)
            ->orderBy('version', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $versions,
        ]);
    }

    /**
     * GET /api/attachments/{id}/stream
     * Stream attachment inline (critical for HTML5 video/audio playback).
     */
    public function stream(int $id)
    {
        $attachment = TaskAttachment::find($id);

        if (!$attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment not found',
            ], 404);
        }

        $filePath = storage_path('app/' . $attachment->file_path);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File not found on disk',
            ], 404);
        }

        return response()->file($filePath, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'inline; filename="' . ($attachment->original_name ?? $attachment->file_name) . '"'
        ]);
    }
}
