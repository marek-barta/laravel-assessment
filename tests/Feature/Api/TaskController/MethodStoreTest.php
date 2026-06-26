<?php

namespace Tests\Feature\Api\TaskController;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MethodStoreTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name'        => 'New Task',
            'description' => 'Some description',
            'status'      => 'todo',
            'priority'    => 'medium',
            'due_date'    => '2026-12-31',
        ], $overrides);
    }

    // -------------------------------------------------------------------------
    // Happy paths
    // -------------------------------------------------------------------------

    public function test_authenticated_user_can_create_task_with_all_fields(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload())
            ->assertStatus(201)
            ->assertJsonFragment([
                'name'     => 'New Task',
                'status'   => 'todo',
                'priority' => 'medium',
            ]);
    }

    public function test_task_is_persisted_in_database(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['name' => 'Persisted Task']))
            ->assertStatus(201);

        $this->assertDatabaseHas('tasks', ['name' => 'Persisted Task', 'user_id' => $user->id]);
    }

    public function test_task_is_assigned_to_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/tasks', $this->validPayload())
            ->assertStatus(201);

        $this->assertEquals($user->id, $response->json('user_id'));
    }

    public function test_can_create_task_without_optional_description(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['description' => null]))
            ->assertStatus(201)
            ->assertJsonFragment(['description' => null]);
    }

    public function test_can_create_task_without_optional_due_date(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['due_date' => null]))
            ->assertStatus(201)
            ->assertJsonFragment(['due_date' => null]);
    }

    public function test_can_create_task_with_all_valid_status_values(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['todo', 'in_progress', 'done'] as $status) {
            $this->postJson('/api/tasks', $this->validPayload(['status' => $status]))
                ->assertStatus(201)
                ->assertJsonFragment(['status' => $status]);
        }
    }

    public function test_can_create_task_with_all_valid_priority_values(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['low', 'medium', 'high'] as $priority) {
            $this->postJson('/api/tasks', $this->validPayload(['priority' => $priority]))
                ->assertStatus(201)
                ->assertJsonFragment(['priority' => $priority]);
        }
    }

    public function test_created_task_is_returned_in_response_body(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/tasks', $this->validPayload())
            ->assertStatus(201);

        $this->assertArrayHasKey('id', $response->json());
        $this->assertNotNull($response->json('id'));
    }

    // -------------------------------------------------------------------------
    // Failure paths – authentication
    // -------------------------------------------------------------------------

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->postJson('/api/tasks', $this->validPayload())->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // Failure paths – validation
    // -------------------------------------------------------------------------

    public function test_missing_name_returns_422_with_error(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['name' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_empty_string_name_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['name' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_name_exceeding_255_characters_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['name' => str_repeat('a', 256)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_name_at_maximum_255_characters_is_accepted(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['name' => str_repeat('a', 255)]))
            ->assertStatus(201);
    }

    public function test_missing_status_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = $this->validPayload();
        unset($payload['status']);

        $this->postJson('/api/tasks', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_invalid_status_value_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['status' => 'pending']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_uppercase_status_value_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['status' => 'TODO']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_missing_priority_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = $this->validPayload();
        unset($payload['priority']);

        $this->postJson('/api/tasks', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_invalid_priority_value_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['priority' => 'critical']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_uppercase_priority_value_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['priority' => 'HIGH']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_invalid_due_date_format_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['due_date' => 'not-a-date']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['due_date']);
    }

    // -------------------------------------------------------------------------
    // Weird / edge cases
    // -------------------------------------------------------------------------

    public function test_name_as_integer_returns_422(): void
    {
        // Laravel 11's `string` validation rule strictly rejects non-string types
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['name' => 12345]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_name_as_array_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', $this->validPayload(['name' => ['array', 'value']]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_extra_fields_in_payload_are_ignored(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/tasks', array_merge($this->validPayload(), [
            'hack'          => 'injected',
            'another_field' => 'value',
        ]))->assertStatus(201);

        $this->assertArrayNotHasKey('hack', $response->json());
    }

    public function test_task_created_by_different_users_are_isolated(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Sanctum::actingAs($userA);
        $this->postJson('/api/tasks', $this->validPayload(['name' => 'Task A']))->assertStatus(201);

        Sanctum::actingAs($userB);
        $this->postJson('/api/tasks', $this->validPayload(['name' => 'Task B']))->assertStatus(201);

        $this->assertDatabaseHas('tasks', ['name' => 'Task A', 'user_id' => $userA->id]);
        $this->assertDatabaseHas('tasks', ['name' => 'Task B', 'user_id' => $userB->id]);
        $this->assertDatabaseMissing('tasks', ['name' => 'Task A', 'user_id' => $userB->id]);
    }
}


