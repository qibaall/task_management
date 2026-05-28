<?php

namespace App\Jobs;

use App\Models\JobLog;
use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;

class ExportTasksReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $format,
        public int $userId,
        public array $filters = []
    ) {}

    public function handle(): void
    {
        $log = JobLog::create([
            'job_type' => "export_{$this->format}",
            'status' => 'processing',
            'payload' => ['format' => $this->format, 'user_id' => $this->userId, 'filters' => $this->filters],
            'started_at' => now(),
        ]);

        try {
            $query = Task::with(['assignedUser:id,name', 'creator:id,name']);

            if (!empty($this->filters['status'])) $query->where('status', $this->filters['status']);
            if (!empty($this->filters['priority'])) $query->where('priority', $this->filters['priority']);
            if (!empty($this->filters['assigned_to'])) $query->where('assigned_user_id', $this->filters['assigned_to']);

            $tasks = $query->get();
            Storage::makeDirectory('exports');

            $filename = $this->format === 'csv'
                ? $this->generateCsv($tasks)
                : $this->generateTextReport($tasks);

            $log->markAsCompleted("Export file: {$filename}");
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            throw $e;
        }
    }

    private function generateCsv(Collection $tasks): string
    {
        $filename = "tasks_export_" . date('Y-m-d_His') . ".csv";
        $path = storage_path("app/exports/{$filename}");

        $fp = fopen($path, 'w');
        fputcsv($fp, ['ID', 'Title', 'Description', 'Status', 'Priority', 'Assigned To', 'Created By', 'Due Date', 'Created At']);

        foreach ($tasks as $task) {
            fputcsv($fp, [
                $task->id, $task->title, $task->description, $task->status, $task->priority,
                $task->assignedUser?->name ?? 'Unassigned', $task->creator?->name ?? 'Unknown',
                $task->due_date?->format('Y-m-d'), $task->created_at->format('Y-m-d H:i:s'),
            ]);
        }
        fclose($fp);
        return $filename;
    }

    private function generateTextReport(Collection $tasks): string
    {
        $filename = "tasks_report_" . date('Y-m-d_His') . ".txt";
        $path = storage_path("app/exports/{$filename}");

        $content = "TASK MANAGEMENT REPORT\n";
        $content .= "Generated: " . now()->format('Y-m-d H:i:s') . "\n";
        $content .= str_repeat('=', 80) . "\n\n";
        $content .= "Total Tasks: " . $tasks->count() . "\n\n";

        foreach (['pending', 'in_progress', 'completed', 'cancelled'] as $status) {
            $count = $tasks->where('status', $status)->count();
            $content .= strtoupper(str_replace('_', ' ', $status)) . ": {$count}\n";
        }
        $content .= "\n" . str_repeat('-', 80) . "\n\n";

        foreach ($tasks as $task) {
            $content .= "#{$task->id} - {$task->title}\n";
            $content .= "  Status: {$task->status} | Priority: {$task->priority}\n";
            $content .= "  Assigned: " . ($task->assignedUser?->name ?? 'Unassigned') . "\n";
            $content .= "  Due: " . ($task->due_date?->format('Y-m-d') ?? 'No deadline') . "\n\n";
        }

        file_put_contents($path, $content);
        return $filename;
    }
}
