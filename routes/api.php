<?php

use App\Http\Controllers\Ww2EventController;
use Illuminate\Support\Facades\Route;

Route::get('/events',       [Ww2EventController::class, 'index']);
Route::get('/events/{id}',  [Ww2EventController::class, 'show']);
