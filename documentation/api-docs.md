# REST API Specifications and Endpoint Docs

Unified API specifications, methods, payloads, and parameter definitions for the TaskSphere Platform.

*   **Base URL**: `http://127.0.0.1:8000/api`
*   **Response Format**: `application/json`

---

## 1. Authentication Specs

### POST `/auth/login`
Authenticates a user and returns a stateless JWT token.

*   **Payload**:
    ```json
    {
      "email": "user@example.com",
      "password": "securepassword"
    }
    ```
*   **Success Response (200 OK)**:
    ```json
    {
      "success": true,
      "message": "Login successful",
      "data": {
        "user": { "id": 1, "name": "John Doe", "email": "user@example.com", "role": "user" },
        "token": "eyJhbGciOi...",
        "token_type": "bearer",
        "expires_in": 3600
      }
    }
    ```

### POST `/auth/logout`
Invalidates the current JWT token (requires `Authorization: Bearer <token>`).

*   **Success Response (200 OK)**:
    ```json
    { "success": true, "message": "Successfully logged out" }
    ```

---

## 2. Tasks CRUD Engine

### GET `/tasks`
Returns a paginated list of tasks, cached using filter parameter MD5 hashing.
*   **Query Parameters**:
    *   `status`: Filter by status (`pending`, `in_progress`, `completed`, `cancelled`)
    *   `priority`: Filter by priority (`low`, `medium`, `high`, `urgent`)
    *   `search`: Search string matching task title or descriptions
    *   `sort_by`: Sort column (`title`, `due_date`, `created_at`, etc.)
    *   `sort_order`: `asc` or `desc`
*   **Success Response (200 OK)**:
    ```json
    {
      "success": true,
      "data": [
        { "id": 1, "title": "Setup database", "status": "pending", "priority": "high" }
      ],
      "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 1 }
    }
    ```

### POST `/tasks`
Creates a new task.
*   **Payload**:
    ```json
    {
      "title": "Design stream architecture",
      "description": "Prepare specs document",
      "status": "pending",
      "priority": "medium",
      "due_date": "2026-12-01"
    }
    ```

### PUT `/tasks/{id}`
Updates a task. Automatically invalidates the task index cache.

### DELETE `/tasks/{id}`
Deletes a task. Requires user to be the task creator or system administrator.

---

## 3. Real-Time and Typing Specs

### GET `/realtime/stream`
Establishes a Server-Sent Events (SSE) stream.
*   **Query Parameters**:
    *   `token`: JWT authentication token (since `EventSource` lacks native header support).
*   **Event Types Emitted**:
    *   `task_updated`: Dispatched when task attributes are updated
    *   `presence_list`: Emits the list of currently active users
    *   `typing_status`: Emits list of active typers in comments

### POST `/realtime/typing`
Broadcasts that a user is typing in a task comment drawer.
*   **Payload**:
    ```json
    {
      "task_id": 1,
      "is_typing": true
    }
    ```

---

## 4. Attachment and Video Streaming

### POST `/tasks/{id}/attachments`
Uploads a file attachment under 50MB. Dispatches processing background job automatically.

### POST `/tasks/{id}/attachments/chunked`
Handles large file chunks (>50MB).
*   **Form Data Fields**:
    *   `chunk`: Binary blob segment
    *   `chunk_number`: Index of the segment (0-based)
    *   `total_chunks`: Total fragments number
    *   `file_name`: Original file name
    *   `upload_id`: Dynamic unique upload token

### GET `/attachments/{id}/stream`
Streams video files inline (supports Range requests for timeline seeking).
*   **Query Parameters**:
    *   `token`: Authenticated JWT token
