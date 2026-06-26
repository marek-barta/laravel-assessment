<?php

namespace Tests\Unit\Api\TaskFilteredController;

use App\Http\Controllers\Api\TaskFilteredController;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MethodIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_json_response_with_200_status(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id]);

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/all', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $controller->index($request, 'all');

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_all_status_returns_all_user_tasks(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(3)->create(['user_id' => $user->id]);

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/all', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $controller->index($request, 'all');

        $this->assertCount(3, json_decode($response->getContent(), true));
    }

    public function test_status_filter_limits_tasks_to_that_status(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'done']);

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/todo', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $controller->index($request, 'todo');
        $rows = json_decode($response->getContent(), true);

        $this->assertCount(1, $rows);
        $this->assertSame('todo', $rows[0]['status']);
    }

    public function test_name_filter_uses_partial_matching(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'name' => 'Fix login bug']);
        Task::factory()->create(['user_id' => $user->id, 'name' => 'Write docs']);

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/all/login', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $controller->index($request, 'all', 'login');
        $rows = json_decode($response->getContent(), true);

        $this->assertCount(1, $rows);
        $this->assertSame('Fix login bug', $rows[0]['name']);
    }

    public function test_status_and_name_filter_are_combined(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo', 'name' => 'Fix login bug']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'done', 'name' => 'Fix login bug']);

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/todo/login', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $controller->index($request, 'todo', 'login');
        $rows = json_decode($response->getContent(), true);

        $this->assertCount(1, $rows);
        $this->assertSame('todo', $rows[0]['status']);
        $this->assertSame('Fix login bug', $rows[0]['name']);
    }

    public function test_name_filter_is_trimmed_before_querying(): void
    {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'name' => 'Write docs']);

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/all/docs', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $controller->index($request, 'all', '  docs  ');
        $rows = json_decode($response->getContent(), true);

        $this->assertCount(1, $rows);
        $this->assertSame('Write docs', $rows[0]['name']);
    }

    public function test_invalid_status_throws_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        $user = User::factory()->create();

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/pending', 'GET');
        $request->setUserResolver(fn () => $user);

        $controller->index($request, 'pending');
    }

    public function test_name_filter_too_long_throws_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        $user = User::factory()->create();
        $longName = str_repeat('a', 256);

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/all/' . $longName, 'GET');
        $request->setUserResolver(fn () => $user);

        $controller->index($request, 'all', $longName);
    }

    public function test_returns_only_authenticated_user_tasks_even_when_others_match(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo', 'name' => 'Mine']);
        Task::factory()->create(['user_id' => $other->id, 'status' => 'todo', 'name' => 'Mine']);

        $controller = new TaskFilteredController();
        $request = Request::create('/api/tasks/filtered/todo/Mine', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = $controller->index($request, 'todo', 'Mine');
        $rows = json_decode($response->getContent(), true);

        $this->assertCount(1, $rows);
        $this->assertSame($user->id, $rows[0]['user_id']);
    }
}

