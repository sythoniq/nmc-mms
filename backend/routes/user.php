<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Middleware\Auth;
use App\Http\Middleware\Role;


Route::post("/user/register", [UserController::class, "register"]);
Route::post("/user/login", [UserController::class, "login"]);

Route::post("/user/{user_id}/assign", function() {
})->middleware(Auth::class, Role::class . ":admin,manager");

