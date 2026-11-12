<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Controllers\MachineryController;

// User routes are from here
Route::post("/user/register", [UserController::class, "register"]);
Route::post("/user/login", [UserController::class, "login"]);

// Machinery routes are from here
Route::get("/machinery", [MachineryController::class, 'index']);
Route::get("/machinery/{asset_number}", [MachineryController::class, 'show']);


