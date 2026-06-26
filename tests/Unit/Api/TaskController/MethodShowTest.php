<?php

namespace Tests\Unit\Api\TaskController;

use App\Http\Controllers\Api\TaskController;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MethodShowTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // -------------------------------------------------------------------------
    // Happy paths
    // -------------------------------------------------------------------------

    public function test_show_returns_json_response_when_user_owns_task(): void
    {
        $controller = new TaskController();
        [$request, $task] = $this->buildOwnerRequest(userId: 1, taskUserId: 1);

        $response = $controller->show($request, $task);

        $this->assertInstanceOf(JsonResponse::class, $response);
    }

    public function test_show_returns_200_when_user_owns_task(): void
    {
        $controller = new TaskController();
        [$request, $task] = $this->buildOwnerRequest(userId: 1, taskUserId: 1);

        $response = $controller->show($request, $task);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_show_returns_the_task_in_response_body(): void
    {
        $controller = new TaskController();

        // Use a real Task instance so JSON serialisation works correctly
        $task = new Task(['name' => 'My Task', 'status' => 'todo', 'priority' => 'low']);
        $task->forceFill(['user_id' => 7]);

        $user = new User();
        $user->forceFill(['id' => 7]);

        $request = Mockery::mock(Request::class);
        $request->shouldReceive('user')->andReturn($user);

        $response = $controller->show($request, $task);

        $data = json_decode($response->getContent(), true);
        $this->assertEquals('My Task', $data['name']);
    }

    // -------------------------------------------------------------------------
    // Authorization failure
    // -------------------------------------------------------------------------

    public function test_show_throws_http_exception_when_user_does_not_own_task(): void
    {
        $controller = new TaskController();
        [$request, $task] = $this->buildOwnerRequest(userId: 1, taskUserId: 2);

        $this->expectException(HttpException::class);

        $controller->show($request, $task);
    }

    public function test_show_throws_403_when_user_does_not_own_task(): void
    {
        $controller = new TaskController();
        [$request, $task] = $this->buildOwnerRequest(userId: 1, taskUserId: 2);

        try {
            $controller->show($request, $task);
            $this->fail('Expected HttpException was not thrown.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }
    }

    public function test_show_throws_403_even_when_user_id_is_adjacent(): void
    {
        // user 5 cannot view task belonging to user 6
        $controller = new TaskController();
        [$request, $task] = $this->buildOwnerRequest(userId: 5, taskUserId: 6);

        try {
            $controller->show($request, $task);
            $this->fail('Expected 403 exception.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }
    }

    // -------------------------------------------------------------------------
    // Edge cases
    // -------------------------------------------------------------------------

    public function test_show_does_not_throw_when_user_id_matches_exactly(): void
    {
        $controller = new TaskController();
        [$request, $task] = $this->buildOwnerRequest(userId: 42, taskUserId: 42);

        $response = $controller->show($request, $task);

        $this->assertEquals(200, $response->getStatusCode());
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Build a request/task pair where the task belongs to taskUserId and the
     * authenticated user has userId. Uses real model instances to avoid issues
     * with Eloquent's __set/__get going through setAttribute on mocks.
     */
    private function buildOwnerRequest(int $userId, int $taskUserId): array
    {
        $user = new User();
        $user->forceFill(['id' => $userId]);

        $task = Mockery::mock(Task::class)->makePartial();
        $task->forceFill(['user_id' => $taskUserId]);

        $request = Mockery::mock(Request::class);
        $request->shouldReceive('user')->andReturn($user);

        return [$request, $task];
    }
}
