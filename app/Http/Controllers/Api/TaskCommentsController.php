<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskCommentsController extends Controller
{
    /**
     * Display a listing of comments for a task owned by the authenticated user.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'task_id' => 'required|integer|exists:tasks,id',
        ]);

        $ownsTask = Task::query()
            ->whereKey($validated['task_id'])
            ->where('user_id', $request->user()->id)
            ->exists();

        abort_unless($ownsTask, 403);

        $comments = Comment::query()
            ->with('author:id,name')
            ->where('task_id', $validated['task_id'])
            ->latest()
            ->get();

        return response()->json($comments);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'content' => 'required|string|max:400',
            'task_id' => 'required|integer|exists:tasks,id',
        ]);

        $ownsTask = Task::query()
            ->whereKey($validated['task_id'])
            ->where('user_id', $request->user()->id)
            ->exists();

        abort_unless($ownsTask, 403);

        $comment = Comment::create([
            'content' => $validated['content'],
            'task_id' => $validated['task_id'],
            'author_id' => $request->user()->id,
        ]);

        $comment->load('author:id,name');

        return response()->json($comment, 201);
    }

}
