<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create 5+ users with different roles
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@taskmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $manager1 = User::create([
            'name' => 'Sarah Johnson',
            'email' => 'sarah@taskmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'manager',
        ]);

        $manager2 = User::create([
            'name' => 'Michael Chen',
            'email' => 'michael@taskmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'manager',
        ]);

        $member1 = User::create([
            'name' => 'Emily Davis',
            'email' => 'emily@taskmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'member',
        ]);

        $member2 = User::create([
            'name' => 'James Wilson',
            'email' => 'james@taskmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'member',
        ]);

        $member3 = User::create([
            'name' => 'Lisa Anderson',
            'email' => 'lisa@taskmanager.com',
            'password' => Hash::make('password123'),
            'role' => 'member',
        ]);

        $users = [$admin, $manager1, $manager2, $member1, $member2, $member3];

        // Create 15+ tasks
        $tasks = [
            ['title' => 'Set up project infrastructure', 'description' => 'Configure CI/CD pipeline, staging and production servers', 'status' => 'completed', 'priority' => 'high', 'assigned_user_id' => $admin->id, 'created_by' => $admin->id, 'due_date' => now()->subDays(5)],
            ['title' => 'Design database schema', 'description' => 'Create ERD and define all tables, relationships, and indexes', 'status' => 'completed', 'priority' => 'high', 'assigned_user_id' => $manager1->id, 'created_by' => $admin->id, 'due_date' => now()->subDays(3)],
            ['title' => 'Implement user authentication', 'description' => 'JWT-based authentication with login, logout, and token refresh', 'status' => 'in_progress', 'priority' => 'high', 'assigned_user_id' => $member1->id, 'created_by' => $manager1->id, 'due_date' => now()->addDays(2)],
            ['title' => 'Build task CRUD API', 'description' => 'REST API endpoints for creating, reading, updating, and deleting tasks', 'status' => 'in_progress', 'priority' => 'high', 'assigned_user_id' => $member2->id, 'created_by' => $manager1->id, 'due_date' => now()->addDays(3)],
            ['title' => 'File upload system', 'description' => 'Implement secure file uploads with validation and thumbnails', 'status' => 'pending', 'priority' => 'medium', 'assigned_user_id' => $member1->id, 'created_by' => $manager2->id, 'due_date' => now()->addDays(5)],
            ['title' => 'Background job queue', 'description' => 'Set up Laravel queue system for async processing', 'status' => 'pending', 'priority' => 'medium', 'assigned_user_id' => $member3->id, 'created_by' => $manager2->id, 'due_date' => now()->addDays(7)],
            ['title' => 'Frontend dashboard design', 'description' => 'Create responsive dashboard with task overview and analytics', 'status' => 'pending', 'priority' => 'medium', 'assigned_user_id' => $member2->id, 'created_by' => $manager1->id, 'due_date' => now()->addDays(10)],
            ['title' => 'Email notification system', 'description' => 'Send email notifications for task assignments and updates', 'status' => 'pending', 'priority' => 'low', 'assigned_user_id' => $member3->id, 'created_by' => $manager1->id, 'due_date' => now()->addDays(12)],
            ['title' => 'Write API documentation', 'description' => 'Document all API endpoints with request/response examples', 'status' => 'pending', 'priority' => 'low', 'assigned_user_id' => $member1->id, 'created_by' => $admin->id, 'due_date' => now()->addDays(14)],
            ['title' => 'Security audit', 'description' => 'Review code for SQL injection, XSS, CSRF vulnerabilities', 'status' => 'pending', 'priority' => 'urgent', 'assigned_user_id' => $admin->id, 'created_by' => $manager2->id, 'due_date' => now()->addDays(1)],
            ['title' => 'Performance optimization', 'description' => 'Optimize database queries, add caching, lazy loading', 'status' => 'pending', 'priority' => 'medium', 'assigned_user_id' => $manager1->id, 'created_by' => $admin->id, 'due_date' => now()->addDays(15)],
            ['title' => 'User role management', 'description' => 'Implement RBAC with admin, manager, and member roles', 'status' => 'in_progress', 'priority' => 'high', 'assigned_user_id' => $member2->id, 'created_by' => $admin->id, 'due_date' => now()->addDays(4)],
            ['title' => 'CSV export feature', 'description' => 'Allow users to export task data as CSV reports', 'status' => 'cancelled', 'priority' => 'low', 'assigned_user_id' => $member3->id, 'created_by' => $manager2->id, 'due_date' => now()->addDays(20)],
            ['title' => 'Mobile responsive layout', 'description' => 'Ensure all pages work on mobile devices', 'status' => 'pending', 'priority' => 'medium', 'assigned_user_id' => $member1->id, 'created_by' => $manager1->id, 'due_date' => now()->addDays(8)],
            ['title' => 'Unit test coverage', 'description' => 'Write PHPUnit tests for all API endpoints with 80%+ coverage', 'status' => 'pending', 'priority' => 'high', 'assigned_user_id' => $manager2->id, 'created_by' => $admin->id, 'due_date' => now()->addDays(6)],
        ];

        $createdTasks = [];
        foreach ($tasks as $taskData) {
            $createdTasks[] = Task::create($taskData);
        }

        // Create 10+ comments
        $comments = [
            ['task_id' => $createdTasks[0]->id, 'user_id' => $admin->id, 'comment' => 'Infrastructure setup completed. All servers running smoothly.'],
            ['task_id' => $createdTasks[0]->id, 'user_id' => $manager1->id, 'comment' => 'Great work! CI/CD pipeline is running well.'],
            ['task_id' => $createdTasks[1]->id, 'user_id' => $manager1->id, 'comment' => 'ERD approved. Moving to implementation phase.'],
            ['task_id' => $createdTasks[2]->id, 'user_id' => $member1->id, 'comment' => 'JWT implementation in progress. Need to add token refresh.'],
            ['task_id' => $createdTasks[2]->id, 'user_id' => $manager1->id, 'comment' => 'Make sure to add rate limiting to the auth endpoints.'],
            ['task_id' => $createdTasks[3]->id, 'user_id' => $member2->id, 'comment' => 'CRUD operations done. Working on filtering and pagination.'],
            ['task_id' => $createdTasks[4]->id, 'user_id' => $manager2->id, 'comment' => 'Please support chunked uploads for large files.'],
            ['task_id' => $createdTasks[6]->id, 'user_id' => $manager1->id, 'comment' => 'Use a modern design with dark mode support.'],
            ['task_id' => $createdTasks[9]->id, 'user_id' => $admin->id, 'comment' => 'This is high priority. Schedule for this week.'],
            ['task_id' => $createdTasks[9]->id, 'user_id' => $manager2->id, 'comment' => 'Will start the audit after the auth module is complete.'],
            ['task_id' => $createdTasks[11]->id, 'user_id' => $member2->id, 'comment' => 'Role-based middleware is almost ready.'],
            ['task_id' => $createdTasks[14]->id, 'user_id' => $manager2->id, 'comment' => 'Targeting 85% coverage minimum for core modules.'],
        ];

        foreach ($comments as $commentData) {
            TaskComment::create($commentData);
        }
    }
}
