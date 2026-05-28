<?php

namespace App\Jobs;

use App\Models\JobLog;
use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendTaskAssignedNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Task $task)
    {
    }

    public function handle(): void
    {
        $log = JobLog::create([
            'job_type' => 'task_assigned_notification',
            'status' => 'processing',
            'payload' => [
                'task_id' => $this->task->id,
                'task_title' => $this->task->title,
                'assigned_user_id' => $this->task->assigned_user_id,
            ],
            'started_at' => now(),
        ]);

        try {
            $user = $this->task->assignedUser;
            if (!$user) {
                $log->markAsFailed('Assigned user not found');
                return;
            }

            // Simulate email sending
            Log::info("Email notification sent to {$user->email}: You have been assigned task '{$this->task->title}'");

            $log->markAsCompleted("Notification sent to {$user->email}");
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            throw $e;
        }
    }
}
