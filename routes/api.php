<?php

use App\Http\Controllers\WeightReadingController;
use Illuminate\Support\Facades\Route;

Route::post('/weight-readings', [WeightReadingController::class, 'store']);
