<?php

use App\Http\Middleware\EnsureJsonApiResponses;
use Illuminate\Support\Facades\Route;

Route::middleware([
    EnsureJsonApiResponses::class,
])
    ->prefix('v1')
    ->name('api.v1.')
    ->group(function (): void {
    });
