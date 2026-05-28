# Comprehensive Setup & Seeding Guide

Follow this guide to configure, seed, and run the **TaskSphere** Task Management Platform locally or in a staging environment.

---

## Prerequisites

Make sure you have the following installed on your host system:
*   **PHP 8.1+**
*   **Composer** (PHP dependency manager)
*   **Node.js 18+** & **npm**
*   **MySQL 8.0+** or MariaDB
*   *Optional:* **FFmpeg** (For exact video frame extraction thumbnails)

---

## 1. Backend (Laravel API) Configuration

### Step 1: Environment File Setup
Copy the example environment settings to active `.env`:
```bash
cp .env.example .env
```

Open the `.env` file and configure your active database connection:
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=your_secure_password
```

### Step 2: Install Packages
Install backend dependencies via Composer:
```bash
composer install
```

### Step 3: Keys Initialization
Generate the application key and JWT secret key:
```bash
php artisan key:generate
php artisan jwt:secret
```

### Step 4: Run Migrations & Seeding
Create tables, indices, and seed mock users and tasks into the database:
```bash
php artisan migrate --seed
```
*This command runs the `DatabaseSeeder.php` which generates standard mock accounts (Admin, Manager, User) for testing.*

### Step 5: Start the Laravel API Server
Start the local development server:
```bash
php artisan serve
```
*The API is now active at `http://127.0.0.1:8000`.*

### Step 6: Start Asynchronous Queue Workers
To process video uploads, thumbnails, virus scans, and report exports in the background, open a new terminal and run:
```bash
php artisan queue:work
```

---

## 2. Frontend (Next.js 16) Configuration

### Step 1: Install Node Packages
Navigate to the `frontend/` directory and install npm packages:
```bash
cd frontend
npm install
```

### Step 2: Set Environment Variables
The frontend connects to the API at `http://127.0.0.1:8000/api` by default. You can customize this by creating an environment file:
Create `frontend/.env.local`:
```ini
NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api
```

### Step 3: Start Dev Server
Launch Next.js in development mode:
```bash
npm run dev
```
*The client dashboard is now active at `http://localhost:3000`.*

---

## Production Deployment Guidelines

If deploying the system to an AWS/DigitalOcean server in production:

### Backend (Production)
1. Set `.env` production flags:
   ```ini
   APP_ENV=production
   APP_DEBUG=false
   ```
2. Configure **Redis** or **Memcached** as cache and queue drivers for sub-millisecond scaling.
3. Use **Supervisor** to monitor and auto-restart `php artisan queue:work` worker processes if they crash.
4. Set up an **Nginx** reverse proxy to handle reverse CORS routing and SSL terminations cleanly.

### Frontend (Production)
1. Compile Next.js production code chunks:
   ```bash
   npm run build
   ```
2. Spawn the optimized build worker:
   ```bash
   npm start
   ```
3. Use a process manager like **PM2** to daemonize and manage the Next.js process in the background.
