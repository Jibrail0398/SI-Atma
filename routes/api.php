<?php

use App\Http\Controllers\Api\PacketController;
use Illuminate\Support\Facades\Route;

Route::get('/packets', [PacketController::class, 'index'])
    ->middleware('throttle:packets-public')
    ->name('api.packets.index');
