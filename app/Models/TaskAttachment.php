<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskAttachment extends Model
{
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'task_id',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'original_name',
        'version',
        'is_latest',
        'version_group',
        'uploaded_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'uploaded_at' => 'datetime',
        'file_size' => 'integer',
        'version' => 'integer',
        'is_latest' => 'boolean',
    ];

    /**
     * The task this attachment belongs to.
     */
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Get all versions of this attachment.
     */
    public function versions()
    {
        return TaskAttachment::where('version_group', $this->version_group)
            ->orderBy('version', 'desc')
            ->get();
    }

    /**
     * Check if this file is an image.
     */
    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Check if this file is a video.
     */
    public function isVideo(): bool
    {
        return str_starts_with($this->mime_type, 'video/');
    }

    /**
     * Get the thumbnail path for images or videos.
     */
    public function getThumbnailPath(): ?string
    {
        if ($this->isImage()) {
            $pathInfo = pathinfo($this->file_path);
            return $pathInfo['dirname'] . '/thumbnails/' . $pathInfo['basename'];
        }
        if ($this->isVideo()) {
            $pathInfo = pathinfo($this->file_path);
            return $pathInfo['dirname'] . '/thumbnails/' . $pathInfo['filename'] . '.jpg';
        }
        return null;
    }

    /**
     * Get simulated adaptive streaming paths (multiple quality levels)
     */
    public function getAdaptiveStreamsAttribute(): array
    {
        if (!$this->isVideo()) {
            return [];
        }
        $pathInfo = pathinfo($this->file_path);
        return [
            '1080p' => $pathInfo['dirname'] . '/streams/1080p_' . $pathInfo['basename'],
            '720p' => $pathInfo['dirname'] . '/streams/720p_' . $pathInfo['basename'],
            '480p' => $pathInfo['dirname'] . '/streams/480p_' . $pathInfo['basename'],
        ];
    }

    /**
     * Get human-readable file size.
     */
    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $factor = floor((strlen($bytes) - 1) / 3);
        return sprintf("%.2f %s", $bytes / pow(1024, $factor), $units[$factor] ?? 'TB');
    }
}
