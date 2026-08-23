<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'message' => 'SimSehat Intra Sandbox — interview reference API. See routes/api.php.',
    ]);
});
