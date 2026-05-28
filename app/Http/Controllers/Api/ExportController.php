<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ExportTasksReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function exportCsv(Request $request): JsonResponse
    {
        ExportTasksReport::dispatch('csv', auth()->id(), $request->only(['status', 'priority', 'assigned_to']));
        return response()->json(['success' => true, 'message' => 'CSV export queued. You will be notified when ready.']);
    }

    public function exportPdf(Request $request): JsonResponse
    {
        ExportTasksReport::dispatch('pdf', auth()->id(), $request->only(['status', 'priority', 'assigned_to']));
        return response()->json(['success' => true, 'message' => 'PDF export queued. You will be notified when ready.']);
    }

    public function downloadExport(string $filename)
    {
        $path = storage_path('app/exports/' . $filename);
        if (!file_exists($path)) {
            return response()->json(['success' => false, 'message' => 'Export file not found'], 404);
        }
        return response()->download($path);
    }
}
