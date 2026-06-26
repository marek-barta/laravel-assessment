<?php

use App\Models\User;
use App\Notifications\DemoTaskNotification;
use Illuminate\Support\Facades\Route;

Route::get('/test-notification', function () {
    // Find or create a mock user to target
    $user = User::first() ?? User::factory()->create([
        'name' => 'Demo User',
        'email' => 'demo@example.com',
    ]);

    $mockTask = [
        'id' => 101,
        'title' => 'Build Laravel Backend Demo Flow',
    ];

    // Trigger the notification
    $user->notify(new DemoTaskNotification($mockTask));

    return response()->json([
        'message' => 'Notification dispatched to log and database!',
        'target_user_id' => $user->id
    ]);
});

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');
