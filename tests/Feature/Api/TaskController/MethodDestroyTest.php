<?php

namespace Tests\Feature\Api\TaskController;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MethodDestroyTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Happy paths
    // -------------------------------------------------------------------------

    public function test_authenticated_owner_can_delete_their_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(204);
    }

    public function test_delete_returns_no_content_body(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(204);
        $this->assertEmpty($response->getContent());
    }

    public function test_task_is_removed_from_database_after_deletion(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(204);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_deleting_one_task_does_not_affect_other_tasks(): void
    {
        $user  = User::factory()->create();
        $taskA = Task::factory()->create(['user_id' => $user->id]);
        $taskB = Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$taskA->id}")->assertStatus(204);

        $this->assertDatabaseMissing('tasks', ['id' => $taskA->id]);
        $this->assertDatabaseHas('tasks', ['id' => $taskB->id]);
    }

    // -------------------------------------------------------------------------
    // Failure paths – authentication & authorization
    // -------------------------------------------------------------------------

    public function test_unauthenticated_request_returns_401(): void
    {
        $task = Task::factory()->create();

        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(401);
    }

    public function test_unauthenticated_request_does_not_delete_task(): void
    {
        $task = Task::factory()->create();

        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(401);

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    public function test_user_cannot_delete_another_users_task_returns_403(): void
    {
        $user      = User::factory()->create();
        $otherUser = User::factory()->create();
        $task      = Task::factory()->create(['user_id' => $otherUser->id]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(403);
    }

    public function test_403_does_not_remove_the_task_from_database(): void
    {
        $user      = User::factory()->create();
        $otherUser = User::factory()->create();
        $task      = Task::factory()->create(['user_id' => $otherUser->id]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(403);

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    public function test_non_existent_task_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/tasks/99999')->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // Edge / weird cases
    // -------------------------------------------------------------------------

    public function test_deleting_already_deleted_task_returns_404(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        $taskId = $task->id;

        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$taskId}")->assertStatus(204);
        $this->deleteJson("/api/tasks/{$taskId}")->assertStatus(404);
    }

    public function test_string_id_in_url_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/tasks/not-a-number')->assertStatus(404);
    }

    public function test_zero_id_in_url_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/tasks/0')->assertStatus(404);
    }

    public function test_attacker_cannot_delete_victim_task_even_with_valid_token(): void
    {
        $victim   = User::factory()->create();
        $attacker = User::factory()->create();
        $task     = Task::factory()->create(['user_id' => $victim->id]);

        Sanctum::actingAs($attacker);

        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(403);

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }
}

