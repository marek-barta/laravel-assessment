<?php

namespace Tests\Feature\Api\TaskFilteredController;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MethodIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_get_all_tasks_with_all_filter(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(3)->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/filtered/all')
            ->assertOk()
            ->assertJsonCount(3);
    }

    public function test_status_filter_returns_only_matching_status(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'in_progress']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'done']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tasks/filtered/todo')->assertOk();

        $statuses = collect($response->json())->pluck('status')->unique()->values()->all();
        $this->assertSame(['todo'], $statuses);
    }

    public function test_name_filter_searches_by_partial_name(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'name' => 'Fix login bug']);
        Task::factory()->create(['user_id' => $user->id, 'name' => 'Write docs']);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/filtered/all/login')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Fix login bug']);
    }

    public function test_status_and_name_filters_work_together(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo', 'name' => 'Fix login bug']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'done', 'name' => 'Fix login bug']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo', 'name' => 'Write docs']);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/filtered/todo/login')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['status' => 'todo', 'name' => 'Fix login bug']);
    }

    public function test_filter_ignores_tasks_of_other_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo', 'name' => 'Mine']);
        Task::factory()->count(3)->create(['user_id' => $other->id, 'status' => 'todo', 'name' => 'Not mine']);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/filtered/todo')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonMissing(['name' => 'Not mine']);
    }

    public function test_returns_empty_array_when_no_task_matches_filters(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'status' => 'done', 'name' => 'Write docs']);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/filtered/todo/login')
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_tasks_are_sorted_by_latest(): void
    {
        $user = User::factory()->create();

        $oldest = Task::factory()->create([
            'user_id' => $user->id,
            'created_at' => now()->subSeconds(2),
            'status' => 'todo',
        ]);

        $newest = Task::factory()->create([
            'user_id' => $user->id,
            'created_at' => now(),
            'status' => 'todo',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tasks/filtered/todo')->assertOk();
        $ids = collect($response->json())->pluck('id')->all();

        $this->assertSame([$newest->id, $oldest->id], $ids);
    }

    public function test_name_filter_is_trimmed_when_spaces_are_provided(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'name' => 'Write docs']);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/filtered/all/%20%20docs%20%20')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Write docs']);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/tasks/filtered/all')->assertStatus(401);
    }

    public function test_invalid_status_filter_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/filtered/pending')->assertStatus(422);
    }

    public function test_name_filter_longer_than_255_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $longName = str_repeat('a', 256);

        $this->getJson('/api/tasks/filtered/all/' . $longName)->assertStatus(422);
    }
}

