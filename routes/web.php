<?php

use App\Http\Controllers\DemoLoginController;
use Illuminate\Support\Facades\Route;

// Everything else is the Filament panel at the site root (app/Providers/Filament/AdminPanelProvider.php).

Route::post('/demo-login/{role}', DemoLoginController::class)
    ->middleware(['web', 'guest', 'throttle:demo-login'])
    ->whereIn('role', ['admin', 'teacher', 'student'])
    ->name('demo.login');
