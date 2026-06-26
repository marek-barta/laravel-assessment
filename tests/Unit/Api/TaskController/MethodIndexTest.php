<?php

namespace Tests\Unit\Api\TaskController;

use App\Http\Controllers\Api\TaskController;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class MethodIndexTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // -------------------------------------------------------------------------
    // Return type / structure
    // -------------------------------------------------------------------------

    public function test_index_returns_a_json_response(): void
    {
        $controller = new TaskController();

        [$request] = $this->buildRequestWithTasks(new Collection([]));

        $response = $controller->index($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
    }

    public function test_index_returns_http_200(): void
    {
        $controller = new TaskController();

        [$request] = $this->buildRequestWithTasks(new Collection([]));

        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    // -------------------------------------------------------------------------
    // Data forwarding
    // -------------------------------------------------------------------------

    public function test_index_returns_the_users_tasks_in_response_body(): void
    {
        $controller = new TaskController();
        $tasks = new Collection([
            $this->makeTask(['name' => 'Task A']),
            $this->makeTask(['name' => 'Task B']),
        ]);

        [$request] = $this->buildRequestWithTasks($tasks);

        $response = $controller->index($request);

        $data = json_decode($response->getContent(), true);
        $this->assertCount(2, $data);
    }

    public function test_index_returns_empty_array_when_collection_is_empty(): void
    {
        $controller = new TaskController();

        [$request] = $this->buildRequestWithTasks(new Collection([]));

        $response = $controller->index($request);

        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertEmpty($data);
    }

    // -------------------------------------------------------------------------
    // Query chain
    // -------------------------------------------------------------------------

    public function test_index_calls_tasks_then_latest_then_get_in_order(): void
    {
        $controller = new TaskController();

        // HasMany satisfies the tasks(): HasMany return type declared on User
        $hasMany = Mockery::mock(HasMany::class);
        $hasMany->shouldReceive('latest')->once()->andReturnSelf();
        $hasMany->shouldReceive('get')->once()->andReturn(new Collection([]));

        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('tasks')->once()->andReturn($hasMany);

        $request = Mockery::mock(Request::class);
        $request->shouldReceive('user')->once()->andReturn($user);

        $controller->index($request);

        // Mockery verifies all expectations on tearDown / Mockery::close()
        $this->assertTrue(true);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function buildRequestWithTasks(Collection $tasks): array
    {
        $hasMany = Mockery::mock(HasMany::class);
        $hasMany->shouldReceive('latest')->andReturnSelf();
        $hasMany->shouldReceive('get')->andReturn($tasks);

        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('tasks')->andReturn($hasMany);

        $request = Mockery::mock(Request::class);
        $request->shouldReceive('user')->andReturn($user);

        return [$request, $user, $tasks];
    }

    private function makeTask(array $attributes = []): \App\Models\Task
    {
        return new \App\Models\Task($attributes);
    }
}

