<?php 

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\MachineryController;


Route::get("/machinery", [MachineryController::class, 'index']);
Route::get("/machinery/{asset_number}", [MachineryController::class, 'show']);


