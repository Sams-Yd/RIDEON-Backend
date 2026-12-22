<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Endpoint pengujian koneksi REST API
Route::get('/status', function () {
    return response()->json([
        'success' => true,
        'message' => 'RIDEON API is running',
        'data' => [
            'application' => 'RIDEON',
            'version' => '1.0.0',
            'status' => 'online',
        ],
    ], 200);
});

// Endpoint profil pengguna yang dilindungi token
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return response()->json([
        'success' => true,
        'data' => $request->user(),
    ]);
});