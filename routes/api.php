<?php

use App\Http\Controllers\DummyDataController;
use Illuminate\Support\Facades\Route;

Route::post('/dummy-data', [DummyDataController::class, 'store']);

