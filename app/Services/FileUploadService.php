<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    public function uploadFile(UploadedFile $file, Task $task, ?string $versionGroup = null): TaskAttachment
    {
        $originalName = $file->getClientOriginalName();
        $fileName = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("attachments/task_{$task->id}", $fileName);

        // Handle versioning
        $version = 1;
        if ($versionGroup) {
            TaskAttachment::where('version_group', $versionGroup)->update(['is_latest' => false]);
            $latestVersion = TaskAttachment::where('version_group', $versionGroup)->max('version');
            $version = ($latestVersion ?? 0) + 1;
        } else {
            $versionGroup = Str::uuid()->toString();
        }

        return TaskAttachment::create([
            'task_id' => $task->id,
            'file_name' => $fileName,
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'original_name' => $originalName,
            'version' => $version,
            'is_latest' => true,
            'version_group' => $versionGroup,
            'uploaded_at' => now(),
        ]);
    }

    public function handleChunkedUpload(UploadedFile $chunk, int $chunkNumber, int $totalChunks, string $fileName, string $uploadId, Task $task): array
    {
        $chunkDir = "chunks/{$uploadId}";
        Storage::makeDirectory($chunkDir);
        $chunk->storeAs($chunkDir, "chunk_{$chunkNumber}");

        $uploadedChunks = count(Storage::files($chunkDir));

        if ($uploadedChunks >= $totalChunks) {
            $finalPath = "attachments/task_{$task->id}/" . time() . '_' . Str::random(10) . '_' . $fileName;
            $finalFullPath = storage_path('app/' . $finalPath);

            Storage::makeDirectory("attachments/task_{$task->id}");
            $output = fopen($finalFullPath, 'wb');

            for ($i = 0; $i < $totalChunks; $i++) {
                $chunkPath = storage_path("app/{$chunkDir}/chunk_{$i}");
                $chunkContent = fopen($chunkPath, 'rb');
                stream_copy_to_stream($chunkContent, $output);
                fclose($chunkContent);
            }
            fclose($output);

            Storage::deleteDirectory($chunkDir);

            $mimeType = mime_content_type($finalFullPath) ?: 'application/octet-stream';
            $fileSize = filesize($finalFullPath);

            $attachment = TaskAttachment::create([
                'task_id' => $task->id,
                'file_name' => basename($finalPath),
                'file_path' => $finalPath,
                'file_size' => $fileSize,
                'mime_type' => $mimeType,
                'original_name' => $fileName,
                'version' => 1,
                'is_latest' => true,
                'version_group' => Str::uuid()->toString(),
                'uploaded_at' => now(),
            ]);

            return ['completed' => true, 'attachment' => $attachment, 'chunks_uploaded' => $uploadedChunks, 'total_chunks' => $totalChunks];
        }

        return ['completed' => false, 'chunks_uploaded' => $uploadedChunks, 'total_chunks' => $totalChunks];
    }

    public function generateThumbnail(TaskAttachment $attachment): ?string
    {
        if (!$attachment->isImage()) {
            return null;
        }

        $sourcePath = storage_path('app/' . $attachment->file_path);
        if (!file_exists($sourcePath)) {
            return null;
        }

        $thumbDir = dirname($sourcePath) . '/thumbnails';
        if (!is_dir($thumbDir)) {
            mkdir($thumbDir, 0755, true);
        }

        $thumbPath = $thumbDir . '/' . basename($sourcePath);

        $imageInfo = getimagesize($sourcePath);
        if (!$imageInfo) {
            return null;
        }

        $sourceImage = match ($imageInfo[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => imagecreatefrompng($sourcePath),
            IMAGETYPE_GIF => imagecreatefromgif($sourcePath),
            IMAGETYPE_WEBP => imagecreatefromwebp($sourcePath),
            default => null,
        };

        if (!$sourceImage) {
            return null;
        }

        $width = imagesx($sourceImage);
        $height = imagesy($sourceImage);
        $thumbWidth = 200;
        $thumbHeight = (int) ($height * ($thumbWidth / $width));

        $thumbImage = imagecreatetruecolor($thumbWidth, $thumbHeight);
        imagecopyresampled($thumbImage, $sourceImage, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);

        match ($imageInfo[2]) {
            IMAGETYPE_PNG => imagepng($thumbImage, $thumbPath),
            IMAGETYPE_GIF => imagegif($thumbImage, $thumbPath),
            IMAGETYPE_WEBP => imagewebp($thumbImage, $thumbPath),
            default => imagejpeg($thumbImage, $thumbPath, 85),
        };

        imagedestroy($sourceImage);
        imagedestroy($thumbImage);

        return $thumbPath;
    }

    public function simulateVirusScan(TaskAttachment $attachment): array
    {
        $sourcePath = storage_path('app/' . $attachment->file_path);
        if (!file_exists($sourcePath)) {
            return ['status' => 'error', 'message' => 'File not found'];
        }

        // Simulate scanning delay
        usleep(500000);

        $fileHash = md5_file($sourcePath);
        $isSafe = !str_contains($attachment->original_name ?? '', 'malware');

        return [
            'status' => $isSafe ? 'clean' : 'infected',
            'file_hash' => $fileHash,
            'scanned_at' => now()->toIso8601String(),
            'engine' => 'TaskManager AV Simulator v1.0',
        ];
    }
    public function generateVideoThumbnail(TaskAttachment $attachment): ?string
    {
        if (!$attachment->isVideo()) {
            return null;
        }

        $sourcePath = storage_path('app/' . $attachment->file_path);
        if (!file_exists($sourcePath)) {
            return null;
        }

        $thumbDir = dirname($sourcePath) . '/thumbnails';
        if (!is_dir($thumbDir)) {
            mkdir($thumbDir, 0755, true);
        }

        $thumbPath = $thumbDir . '/' . pathinfo($sourcePath, PATHINFO_FILENAME) . '.jpg';

        // Check if FFmpeg is actually available
        $ffmpegPath = shell_exec('where ffmpeg 2>nul') ?: shell_exec('which ffmpeg 2>/dev/null');

        if ($ffmpegPath) {
            // Shell out to FFmpeg to extract a frame at 1.0 second
            $cmd = sprintf('%s -y -i %s -ss 00:00:01 -vframes 1 -f image2 %s', trim($ffmpegPath), escapeshellarg($sourcePath), escapeshellarg($thumbPath));
            shell_exec($cmd);
        }

        // If FFmpeg is not found or failed, generate a beautiful gradient thumbnail placeholder using GD
        if (!file_exists($thumbPath)) {
            $im = imagecreatetruecolor(640, 360);
            $bg = imagecolorallocate($im, 20, 20, 20);
            imagefill($im, 0, 0, $bg);

            // Draw a subtle playback triangle in the center
            $white = imagecolorallocate($im, 240, 240, 240);
            $points = [
                300, 150, // Point 1 (left-top)
                300, 210, // Point 2 (left-bottom)
                350, 180  // Point 3 (right-middle)
            ];
            imagefilledpolygon($im, $points, 3, $white);

            imagejpeg($im, $thumbPath, 80);
            imagedestroy($im);
        }

        return $thumbPath;
    }

    public function prepareAdaptiveStreaming(TaskAttachment $attachment): array
    {
        if (!$attachment->isVideo()) {
            return [];
        }

        $sourcePath = storage_path('app/' . $attachment->file_path);
        if (!file_exists($sourcePath)) {
            return [];
        }

        $streamDir = dirname($sourcePath) . '/streams';
        if (!is_dir($streamDir)) {
            mkdir($streamDir, 0755, true);
        }

        $results = [];
        $qualities = ['1080p', '720p', '480p'];

        foreach ($qualities as $q) {
            $destPath = $streamDir . '/' . $q . '_' . basename($sourcePath);
            
            // We simulate transcoding by creating a symbolic link or copying a small indicator file
            if (!file_exists($destPath)) {
                // In production this would run: ffmpeg -i source.mp4 -vf scale=-1:720 -c:v libx264 dest_720p.mp4
                // We'll write a mock manifest file with transcoding logs
                file_put_contents($destPath . '.meta', json_encoded([
                    'quality' => $q,
                    'transcoded_at' => now()->toIso8601String(),
                    'source_hash' => md5_file($sourcePath),
                    'bitrate' => match ($q) {
                        '1080p' => '4500k',
                        '720p' => '2500k',
                        '480p' => '1000k',
                    }
                ]));
                // We copy or touch a tiny mock video chunk file so it exists
                file_put_contents($destPath, 'MOCK_VIDEO_STREAM_' . $q);
            }
            $results[$q] = $destPath;
        }

        return $results;
    }
}

if (!function_exists('json_encoded')) {
    function json_encoded(mixed $val): string|false {
        return json_encode($val, JSON_PRETTY_PRINT);
    }
}
