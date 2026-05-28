# Enterprise Architecture & Technical Decisions Document

This document outlines the core architectural paradigms, system designs, and critical engineering decisions made during the development of the **TaskSphere** Task Management Platform.

---

## 1. Real-time Communication (Server-Sent Events)

### Decision: Native Server-Sent Events (SSE) over WebSockets
For real-time dashboard state synchronization, user presence indicators, and typing status broadcasts, we chose **Server-Sent Events (SSE)** rather than heavier WebSocket servers (like Pusher or custom Laravel Reverb sockets).

#### Architectural Rationale:
*   **Zero-Setup client connectivity**: SSE is built directly into all modern web browsers out-of-the-box via the `EventSource` API. This eliminates the need to install and configure complex socket client npm dependencies on the frontend.
*   **Stateless HTTP Transport**: SSE runs entirely over standard HTTP (port 80), bypassing corporate firewalls that often block raw WebSocket ports.
*   **Windows / Single-Threaded Development Optimization**: To prevent infinite loop requests from blocking single-threaded development environments (like `php artisan serve` on Windows), we implemented an **active loop-yielding mechanism**:
    ```php
    $loopCount = 0;
    while (!connection_aborted() && $loopCount < 3) {
        $loopCount++;
        // Emit events...
        sleep(1);
    }
    ```
    This loop executes exactly 3 times (3 seconds) and returns. The browser's native client seamlessly reconnects in the background, allowing parallel requests to resolve instantly and preventing dashboard stalling.

---

## 2. Asynchronous Video Processing Pipeline

### Decision: Queue-driven Transcoding with GD Library Fail-safes
When video attachments are uploaded (chunked support provided for media exceeding 50MB), they trigger an asynchronous background job `ProcessFileUpload` dispatched to the Laravel queue (`database` driver).

```mermaid
graph TD
    A[Video Uploaded] --> B[Dispatch ProcessFileUpload Job]
    B --> C{FFmpeg Available?}
    C -- Yes --> D[Extract 1.0s preview frame via CLI]
    C -- No --> E[GD Library Cover Generator Fallback]
    D --> F[Register jpg thumbnail]
    E --> F[Register jpg thumbnail]
    F --> G[Generate 1080p, 720p, 480p metadata segments]
```

#### GD Graphic Canvas Fallback:
If the host system does not have the `ffmpeg` binary installed, the processing pipeline gracefully falls back to generating a beautiful dark-mode playback cover graphics card dynamically using the **PHP GD Library**:
*   Draws a solid modern dark frame (`640x360`).
*   Draws a custom centered playback triangular icon using geometric pixel coordinates.
*   Converts and saves the dynamic canvas as an optimized `.jpg` thumbnail.

---

## 3. Secure Video Stream Player

### Decision: Inline Stream Responses with range request support
Instead of playing videos using standard download responses (which set `Content-Disposition: attachment` and block HTML5 player rendering), we created a dedicated `/stream` API:

```php
return response()->file($filePath, [
    'Content-Type' => $attachment->mime_type,
    'Content-Disposition' => 'inline; filename="' . $filename . '"'
]);
```

#### Key Benefits:
*   **Inline Display**: Tells the browser to render the stream immediately rather than prompting for download.
*   **Timeline Seeking**: Supports HTTP range requests out-of-the-box, allowing the user to scrub back and forth on our custom transparent overlay controller smoothly.
*   **Token Protection**: Requires JWT verification passed as a URL query parameter (`?token=TOKEN`) to prevent unauthenticated hotlinking.

---

## 4. API Response Caching & Invalidation

### Decision: Filter-based cache hashing with mutative invalidation hooks
To maintain sub-millisecond API responses for task boards while supporting robust pagination and search filters, we implemented **automatic filter-matching cache wrappers**:

```php
$cacheKey = 'tasks_list_' . $userId . '_' . md5(json_encode($request->all()));
```

#### Guaranteed Cache Consistency:
To ensure the task board remains accurate, every mutative action (`store`, `update`, `delete`, `bulkStatusUpdate`) runs an automated **cache-busting trigger** `clearTaskCache()`. This instantly invalidates all cached indexes for that user, ensuring real-time consistency.
