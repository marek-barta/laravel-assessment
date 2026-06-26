<?php

namespace Tests\Feature\Api\TaskController;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MethodIndexTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Happy paths
    // -------------------------------------------------------------------------

    public function test_authenticated_user_receives_200_with_their_tasks(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(3)->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_returns_empty_array_when_user_has_no_tasks(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertStatus(200)
            ->assertExactJson([]);
    }

    public function test_tasks_are_returned_in_descending_creation_order(): void
    {
        $user = User::factory()->create();

        // Stagger timestamps so `latest()` produces a deterministic order
        $first  = Task::factory()->create(['user_id' => $user->id, 'created_at' => now()->subSeconds(2)]);
        $second = Task::factory()->create(['user_id' => $user->id, 'created_at' => now()->subSecond()]);
        $third  = Task::factory()->create(['user_id' => $user->id, 'created_at' => now()]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tasks')->assertStatus(200);
        $ids = collect($response->json())->pluck('id')->all();

        $this->assertEquals([$third->id, $second->id, $first->id], $ids);
    }

    public function test_response_contains_expected_task_fields(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id'     => $user->id,
            'name'        => 'Write docs',
            'description' => 'All the docs',
            'status'      => 'todo',
            'priority'    => 'high',
            'due_date'    => '2026-07-01',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertStatus(200)
            ->assertJsonFragment([
                'id'          => $task->id,
                'name'        => 'Write docs',
                'description' => 'All the docs',
                'status'      => 'todo',
                'priority'    => 'high',
            ])
            // due_date is serialised as full ISO-8601 by Eloquent's date cast
            ->assertJsonPath('0.due_date', fn ($v) => str_starts_with((string) $v, '2026-07-01'));
    }

    public function test_single_task_is_returned_as_a_json_array_with_one_item(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tasks')->assertStatus(200);
        $this->assertIsArray($response->json());
        $this->assertCount(1, $response->json());
    }

    // -------------------------------------------------------------------------
    // Failure paths
    // -------------------------------------------------------------------------

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/tasks')->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // Edge / isolation cases
    // -------------------------------------------------------------------------

    public function test_user_only_sees_their_own_tasks_not_other_users(): void
    {
        $user      = User::factory()->create();
        $otherUser = User::factory()->create();

        Task::factory()->count(3)->create(['user_id' => $user->id]);
        Task::factory()->count(5)->create(['user_id' => $otherUser->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_foreign_task_names_are_absent_from_response(): void
    {
        $user      = User::factory()->create();
        $otherUser = User::factory()->create();

        Task::factory()->create(['user_id' => $otherUser->id, 'name' => 'Foreign task']);
        Task::factory()->create(['user_id' => $user->id, 'name' => 'My task']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tasks')->assertStatus(200);
        $names = collect($response->json())->pluck('name')->all();

        $this->assertNotContains('Foreign task', $names);
        $this->assertContains('My task', $names);
    }

    public function test_response_content_type_is_json(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/json');
    }
}



