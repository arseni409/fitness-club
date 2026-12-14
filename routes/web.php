<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'application' => config('app.name'),
    'admin_panel' => url('/admin'),
    'api' => url('/api'),
]));
