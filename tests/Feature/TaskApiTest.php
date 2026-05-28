<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a test user
        $this->user = User::create([
            'name' => 'Test Engineer',
            'email' => 'engineer@test.com',
            'password' => bcrypt('password123'),
            'role' => 'member',
        ]);

        // Generate JWT token for testing
        $this->token = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($this->user);
    }

    /**
     * Test successful login returning JWT token.
     */
    public function test_user_can_login_successfully(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'engineer@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user',
                    'token',
                    'token_type',
                    'expires_in',
                ],
            ]);
    }

    /**
     * Test creating a task under JWT auth.
     */
    public function test_authenticated_user_can_create_task(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/tasks', [
                'title' => 'Implement PHPUnit Tests',
                'description' => 'Verify endpoint functionalities',
                'status' => 'in_progress',
                'priority' => 'high',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Implement PHPUnit Tests')
            ->assertJsonPath('data.priority', 'high');

        $this->assertDatabaseHas('tasks', [
            'title' => 'Implement PHPUnit Tests',
            'created_by' => $this->user->id,
        ]);
    }

    /**
     * Test that task listings are cached and correctly invalidated upon mutation.
     */
    public function test_tasks_list_is_cached_and_invalidated(): void
    {
        // Create sample tasks
        Task::create([
            'title' => 'Task A',
            'status' => 'pending',
            'priority' => 'low',
            'created_by' => $this->user->id,
        ]);

        // Fetch task list 1st time (populates cache)
        $response1 = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/tasks');
        $response1->assertStatus(200);

        $cacheKey = 'tasks_list_' . $this->user->id . '_' . md5(json_encode([]));
        $this->assertTrue(Cache::has($cacheKey), 'Task list cache should be populated.');

        // Update a task (should trigger cache bust)
        $task = Task::first();
        $updateResponse = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Task A Updated',
            ]);
        $updateResponse->assertStatus(200);

        // Verify cache was busted successfully
        $this->assertFalse(Cache::has($cacheKey), 'Task list cache should be invalidated after task mutation.');
    }
}
