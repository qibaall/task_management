<?php

namespace App\Jobs;

use App\Models\JobLog;
use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BulkTaskStatusUpdate implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public array $taskIds,
        public string $status,
        public int $userId
    ) {}

    public function handle(): void
    {
        $log = JobLog::create([
            'job_type' => 'bulk_status_update',
            'status' => 'processing',
            'payload' => ['task_ids' => $this->taskIds, 'status' => $this->status, 'user_id' => $this->userId],
            'started_at' => now(),
        ]);

        try {
            $updated = Task::whereIn('id', $this->taskIds)->update(['status' => $this->status]);
            $log->markAsCompleted("Updated {$updated} tasks to status: {$this->status}");
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            throw $e;
        }
    }
}
