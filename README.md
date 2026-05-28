# TaskSphere - Enterprise Task Management Platform

TaskSphere is a professional, high-performance task management system built using a premium full-stack architecture: a robust, RESTful **Laravel 10 (PHP 8.1)** API backend paired with a high-fidelity **Next.js 16 (App Router + TypeScript)** user interface, polished with sleek **Tailwind CSS** transitions and rich animations.

---

## Key Features

*   **Secure Authentication**: Managed using stateless JWT (JSON Web Tokens) with seamless token refresh handling.
*   **Interactive Task Board**: Dynamic drag-and-drop workflow dashboard featuring full CRUD operations, advanced filters (status, priority, search), and bulk status updates.
*   **Sub-second Real-time Sync (SSE)**: Native, non-blocking **Server-Sent Events (SSE)** connection that streams live task modifications, task comments, typing status updates, and user presence lists silently.
*   **Advanced Video Streaming**:
    *   Uploads video attachments directly (chunks supported for large files > 50MB).
    *   Generates video playback preview cover canvas dynamically in the queue worker (using `ffmpeg` with GD fallback).
    *   Streams video inline with custom timeline sliders, volume adjustment, and screen resizing.
*   **Job Processing Queue**: Manages heavy operations (automated virus scanning, report compiling, video scaling) asynchronously inside a Laravel background worker.
*   **Performance Caching**: Caches user-specific task lists with md5-hashed parameter matching and intelligent cache-busting triggers to preserve sub-millisecond API response rates.

---

## Project Structure

```
project-root/ (Laravel Backend)
├── app/                      # Core backend logic (Controllers, Models, Jobs, Services)
├── config/                   # Backend application configuration
├── database/                 # Migrations and database seeders
├── routes/                   # REST API routes definition
├── tests/                    # Backend unit & integration test suites
├── frontend/                 # Next.js Application Client
│   ├── app/                  # App Router pages and globals
│   ├── components/           # Reusable client components (VideoPlayer, TaskBoard, Sidebar)
│   ├── lib/                  # State hooks, JWT contexts, and API clients
│   └── package.json          # Frontend packages and scripts
├── documentation/            # Enterprise System Documentation
│   ├── api-docs.md           # Unified REST API Endpoint Specifications
│   ├── architecture.md       # Core Systems Design & Engineering Decisions
│   └── setup-guide.md        # Comprehensive Setup, Seeding & Deploy Guide
└── README.md                 # Primary system index
```

---

## Installation & Setup

### 1. Backend (Laravel API) Setup

1.  **Environment Configuration**:
    Copy the sample configuration file and customize your settings:
    ```bash
    cp .env.example .env
    ```
    *Configure your database (e.g., `DB_DATABASE=task_management`), cache, and queue connections.*

2.  **Install Dependencies**:
    ```bash
    composer install
    ```

3.  **Generate Application Key & JWT secret key**:
    ```bash
    php artisan key:generate
    php artisan jwt:secret
    ```

4.  **Database Migration & Seeding**:
    Build the schemas and inject mock sample users and tasks:
    ```bash
    php artisan migrate --seed
    ```

5.  **Start Services**:
    Open two terminal windows to run the server and queue workers simultaneously:
    *   **Server**: `php artisan serve` (Runs on `http://127.0.0.1:8000`)
    *   **Queue Workers**: `php artisan queue:work`

---

### 2. Frontend (Next.js 16) Setup

1.  **Navigate to directory**:
    ```bash
    cd frontend
    ```

2.  **Install Dependencies**:
    ```bash
    npm install
    ```

3.  **Start Development Server**:
    ```bash
    npm run dev
    ```
    *Open [http://localhost:3000](http://localhost:3000) to view the application.*

---

## Testing Suites

### Backend Unit & Integration Tests
Execute standard PHPUnit test assertions:
```bash
php artisan test
```

### Frontend Type checking & Production Compile
Run TypeScript verification and compile production chunks:
```bash
npm run build
```

---

## Documentation Index
For deep technical explorations, refer to our detailed documentation artifacts:
*   [Core Setup & Seeding Guide](file:///d:/test/documentation/setup-guide.md)
*   [Systems Architecture & Decisions](file:///d:/test/documentation/architecture.md)
*   [REST API Specs & Endpoints](file:///d:/test/documentation/api-docs.md)
