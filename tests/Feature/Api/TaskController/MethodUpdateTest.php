<?php

namespace Tests\Feature\Api\TaskController;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MethodUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name'        => 'Updated Task',
            'description' => 'Updated description',
            'status'      => 'in_progress',
            'priority'    => 'high',
            'due_date'    => '2026-12-31',
        ], $overrides);
    }

    // -------------------------------------------------------------------------
    // Happy paths
    // -------------------------------------------------------------------------

    public function test_authenticated_owner_can_update_all_fields(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->putJson("/api/tasks/{$task->id}", $this->validPayload())
            ->assertStatus(200)
            ->assertJsonFragment([
                'name'        => 'Updated Task',
                'description' => 'Updated description',
                'status'      => 'in_progress',
                'priority'    => 'high',
            ])
            // due_date is serialised as full ISO-8601 by Eloquent's date cast
            ->assertJsonPath('due_date', fn ($v) => str_starts_with((string) $v, '2026-12-31'));
    }

    public function test_updated_values_are_persisted_in_database(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->putJson("/api/tasks/{$task->id}", $this->validPayload(['name' => 'Saved Name']))
            ->assertStatus(200);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'name' => 'Saved Name']);
    }

    public function test_partial_update_only_name_leaves_other_fields_unchanged(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id'  => $user->id,
            'status'   => 'todo',
            'priority' => 'low',
        ]);

        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['name' => 'Only Name Changed'])
            ->assertStatus(200)
            ->assertJsonFragment([
                'name'     => 'Only Name Changed',
                'status'   => 'todo',
                'priority' => 'low',
            ]);
    }

    public function test_partial_update_only_status(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id, 'status' => 'todo']);

        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'done'])
            ->assertStatus(200)
            ->assertJsonFragment(['status' => 'done']);
    }

    public function test_partial_update_only_priority(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id, 'priority' => 'low']);

        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['priority' => 'high'])
            ->assertStatus(200)
            ->assertJsonFragment(['priority' => 'high']);
    }

    public function test_can_set_due_date_to_null(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id, 'due_date' => '2026-06-01']);

        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['due_date' => null])
            ->assertStatus(200)
            ->assertJsonFragment(['due_date' => null]);
    }

    public function test_can_set_description_to_null(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id, 'description' => 'Original desc']);

        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['description' => null])
            ->assertStatus(200)
            ->assertJsonFragment(['description' => null]);
    }

    public function test_patch_and_put_both_work_for_full_update(): void
    {
        $user  = User::factory()->create();
        $taskA = Task::factory()->create(['user_id' => $user->id]);
        $taskB = Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->putJson("/api/tasks/{$taskA->id}", $this->validPayload())->assertStatus(200);
        $this->patchJson("/api/tasks/{$taskB->id}", $this->validPayload())->assertStatus(200);
    }

    // -------------------------------------------------------------------------
    // Failure paths – authentication & authorization
    // -------------------------------------------------------------------------

    public function test_unauthenticated_request_returns_401(): void
    {
        $task = Task::factory()->create();

        $this->putJson("/api/tasks/{$task->id}", $this->validPayload())->assertStatus(401);
    }

    public function test_user_cannot_update_another_users_task_returns_403(): void
    {
        $user      = User::factory()->create();
        $otherUser = User::factory()->create();
        $task      = Task::factory()->create(['user_id' => $otherUser->id]);

        Sanctum::actingAs($user);

        $this->putJson("/api/tasks/{$task->id}", $this->validPayload())->assertStatus(403);
    }

    public function test_non_existent_task_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/tasks/99999', $this->validPayload())->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // Failure paths – validation
    // -------------------------------------------------------------------------

    public function test_empty_name_returns_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['name' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_name_exceeding_255_characters_returns_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['name' => str_repeat('x', 256)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_invalid_status_value_returns_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'closed'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_uppercase_status_returns_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'DONE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_invalid_priority_value_returns_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['priority' => 'urgent'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_invalid_due_date_format_returns_422(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", ['due_date' => 'tomorrow'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['due_date']);
    }

    // -------------------------------------------------------------------------
    // Edge / weird cases
    // -------------------------------------------------------------------------

    public function test_sending_empty_body_does_not_change_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'name'    => 'Original Name',
            'status'  => 'todo',
        ]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", [])
            ->assertStatus(200);

        $this->assertDatabaseHas('tasks', [
            'id'     => $task->id,
            'name'   => 'Original Name',
            'status' => 'todo',
        ]);
    }

    public function test_403_not_leaked_when_task_does_not_exist(): void
    {
        // A user should not be able to distinguish "task not found" from "forbidden"
        // via route model binding; non-existent resources always yield 404.
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/tasks/99999', $this->validPayload())->assertStatus(404);
    }

    public function test_extra_payload_fields_are_ignored(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $response = $this->patchJson("/api/tasks/{$task->id}", array_merge(
            $this->validPayload(),
            ['injected' => 'data', 'user_id' => 999]
        ))->assertStatus(200);

        $this->assertArrayNotHasKey('injected', $response->json());
        $this->assertEquals($user->id, $response->json('user_id'));
    }
}


