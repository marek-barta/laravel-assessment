<?php

namespace Tests\Feature\Api\TaskController;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MethodShowTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Happy paths
    // -------------------------------------------------------------------------

    public function test_authenticated_user_can_view_their_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $task->id]);
    }

    public function test_response_contains_all_expected_task_fields(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id'     => $user->id,
            'name'        => 'Fix bug #42',
            'description' => 'A nasty one',
            'status'      => 'in_progress',
            'priority'    => 'medium',
            'due_date'    => '2026-08-15',
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertStatus(200)
            ->assertJson([
                'id'          => $task->id,
                'user_id'     => $user->id,
                'name'        => 'Fix bug #42',
                'description' => 'A nasty one',
                'status'      => 'in_progress',
                'priority'    => 'medium',
            ])
            // due_date is serialised as full ISO-8601 by Eloquent's date cast
            ->assertJsonPath('due_date', fn ($v) => str_starts_with((string) $v, '2026-08-15'));
    }

    public function test_task_with_null_description_and_due_date_is_returned_correctly(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id'     => $user->id,
            'description' => null,
            'due_date'    => null,
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertStatus(200)
            ->assertJsonFragment([
                'description' => null,
                'due_date'    => null,
            ]);
    }

    // -------------------------------------------------------------------------
    // Failure paths
    // -------------------------------------------------------------------------

    public function test_unauthenticated_request_returns_401(): void
    {
        $task = Task::factory()->create();

        $this->getJson("/api/tasks/{$task->id}")->assertStatus(401);
    }

    public function test_user_cannot_view_another_users_task_returns_403(): void
    {
        $user      = User::factory()->create();
        $otherUser = User::factory()->create();
        $task      = Task::factory()->create(['user_id' => $otherUser->id]);

        Sanctum::actingAs($user);

        $this->getJson("/api/tasks/{$task->id}")->assertStatus(403);
    }

    public function test_non_existent_task_returns_404(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/99999')->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // Edge / weird cases
    // -------------------------------------------------------------------------

    public function test_string_id_in_url_returns_404(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/not-a-number')->assertStatus(404);
    }

    public function test_zero_id_in_url_returns_404(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/0')->assertStatus(404);
    }

    public function test_task_shown_to_owner_is_not_accessible_by_another_user_even_with_valid_token(): void
    {
        $owner = User::factory()->create();
        $task  = Task::factory()->create(['user_id' => $owner->id]);

        $attacker = User::factory()->create();
        Sanctum::actingAs($attacker);

        $this->getJson("/api/tasks/{$task->id}")->assertStatus(403);
    }

    public function test_deleted_task_returns_404(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        $taskId = $task->id;
        $task->delete();

        Sanctum::actingAs($user);

        $this->getJson("/api/tasks/{$taskId}")->assertStatus(404);
    }
}


