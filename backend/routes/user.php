<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| Public endpoints handle registration and login. Protected endpoints pass
| through `auth.jwt` (and `role:...` where restricted to managers/admins).
*/

Route::post('/user/register', [UserController::class, 'register']);
Route::post('/user/login', [UserController::class, 'login']);

Route::middleware('auth.jwt')->group(function () {
    // Returns the authenticated user's profile for session hydration.
    Route::get('/user/me', [UserController::class, 'currentUser']);

    // Lists users (supports ?role=technician) for work order & request assignment.
    Route::get('/users', [UserController::class, 'index'])->middleware('role:admin,manager');
		Route::get('/user/{user_id}', [UserController::class, 'getUserById'])->middleware('role:admin,manager');

    // Allows System Administrators to change a user's RBAC role.
    Route::patch('/users/{user_id}/role', [UserController::class, 'updateRole'])->middleware('role:admin');
});
