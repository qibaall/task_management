<?php

namespace App\Jobs;

use App\Models\JobLog;
use App\Models\TaskAttachment;
use App\Services\FileUploadService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessFileUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public TaskAttachment $attachment)
    {
    }

    public function handle(FileUploadService $service): void
    {
        $log = JobLog::create([
            'job_type' => 'file_processing',
            'status' => 'processing',
            'payload' => ['attachment_id' => $this->attachment->id, 'file_name' => $this->attachment->file_name],
            'started_at' => now(),
        ]);

        try {
            $results = [];

            // Generate thumbnail for images
            if ($this->attachment->isImage()) {
                $thumbPath = $service->generateThumbnail($this->attachment);
                $results['thumbnail'] = $thumbPath ? 'generated' : 'failed';
                Log::info("Thumbnail generation for attachment {$this->attachment->id}: " . ($thumbPath ? 'success' : 'failed'));
            }

            // Generate thumbnail & streaming files for videos
            if ($this->attachment->isVideo()) {
                $thumbPath = $service->generateVideoThumbnail($this->attachment);
                $results['video_thumbnail'] = $thumbPath ? 'generated' : 'failed';

                $streams = $service->prepareAdaptiveStreaming($this->attachment);
                $results['adaptive_streams'] = count($streams) > 0 ? 'prepared' : 'failed';

                Log::info("Video processing for attachment {$this->attachment->id}: thumbnail=" . ($thumbPath ? 'success' : 'failed') . ", streams=" . (count($streams) > 0 ? 'success' : 'failed'));
            }

            // Virus scan simulation
            $scanResult = $service->simulateVirusScan($this->attachment);
            $results['virus_scan'] = $scanResult;
            Log::info("Virus scan for attachment {$this->attachment->id}: {$scanResult['status']}");

            if ($scanResult['status'] === 'infected') {
                $this->attachment->delete();
                $log->markAsFailed('File flagged as infected and removed');
                return;
            }

            $log->markAsCompleted(json_encode($results));
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            throw $e;
        }
    }
}
