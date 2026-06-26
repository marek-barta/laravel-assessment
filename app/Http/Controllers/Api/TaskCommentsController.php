<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatusFilter;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskCommentsController extends Controller
{
//    /**
//     * Display a listing of the resource.
//     */
//    public function index(Request $request)
//    {
//        return response()->json(
//            $request->user()->tasks()->latest()->get()
//        );
//    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'content' => 'required|string|max:400',
            'task_id' => 'required|integer|exists:tasks,id',
        ]);

        $comment = (new Comment([
            'content' => $validated['content'],
            'task_id' => $validated['task_id'],
            'author_id' => auth()->id(),
        ]))->save();


        return response()->json($comment, 201);
    }

}
