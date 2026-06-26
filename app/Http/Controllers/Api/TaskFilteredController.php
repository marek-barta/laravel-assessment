<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TaskFilteredController extends Controller
{
    /**
     * Display a listing of filtered tasks.
     */
    public function index(Request $request, string $statusFilter, ?string $nameFilter = null)
    {
        validator(
            ['statusFilter' => $statusFilter, 'nameFilter' => $nameFilter],
            [
                'statusFilter' => 'required|string|in:all,todo,in_progress,done',
                'nameFilter' => 'nullable|string|max:255',
            ]
        )->validate();

        $trimmedName = trim($nameFilter ?? '');

        $tasks = $request->user()
            ->tasks()
            ->when($statusFilter !== 'all', function ($query) use ($statusFilter) {
                $query->where('status', $statusFilter);
            })
            ->when($trimmedName !== '', function ($query) use ($trimmedName) {
                $query->where('name', 'like', "%$trimmedName%");
            })
            ->latest()
            ->get();

        return response()->json($tasks);
    }

}
