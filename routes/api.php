<?php

use Illuminate\Http\Request;
use App\Http\Controllers\MeetingController;
use App\Http\Resources\UserCollection;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:api')->get('/users', function (Request $request) {
    return  UserCollection::collection(App\User::with('roles')->get());
});

Route::middleware('auth:api')->post('/meeting/create', [MeetingController::class, 'store']);
Route::middleware('auth:api')->delete('/meeting/delete/{meeting}', [MeetingController::class, 'delete']);
