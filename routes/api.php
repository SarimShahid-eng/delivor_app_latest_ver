<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Administrator\APIDataController;
use App\Http\Controllers\AppUserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (Android app)
|--------------------------------------------------------------------------
|
| Ported 1:1 from the legacy routes/api.php — same URIs (prefixed with /api),
| verbs, middleware and response formats.
|
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

// Legacy (v1) endpoints
Route::get('/get_data', [APIDataController::class, 'getAllDatta']);
Route::post('/sync_data', [APIDataController::class, 'SyncData']);

Route::post('/customer_order', [APIDataController::class, 'customer_order']);
Route::get('/get_my_order', [APIDataController::class, 'get_my_order']);
Route::get('/order_details', [APIDataController::class, 'order_details']);

Route::post('/customer_order_return', [APIDataController::class, 'customer_order_return']);
Route::get('/get_my_order_return', [APIDataController::class, 'get_my_order_return']);
Route::get('/order_return_details', [APIDataController::class, 'order_return_details']);

Route::get('/version', [APIDataController::class, 'androidVersion']);

// Current app endpoints
Route::post('user/login', [AppUserController::class, 'login']);

Route::prefix('user')->middleware(['basicAuth'])->group(function () {

    Route::get('/task_statistics', [AppUserController::class, 'task_statistics']);
    Route::get('/task_details', [AppUserController::class, 'task_details']);
    Route::get('/get_data', [AppUserController::class, 'get_All_Datta']);
    Route::get('/get_policies', [AppUserController::class, 'get_policies']);

    Route::get('/home', [AppUserController::class, 'home']);
    Route::middleware('customerActive')->group(function () {
        Route::post('/customer_order', [AppUserController::class, 'customer_order']);
    });
    Route::get('/get_my_order', [AppUserController::class, 'get_my_order']);
    Route::get('/order_details', [AppUserController::class, 'order_details']);
    Route::get('/customer_order_cancel', [AppUserController::class, 'customer_order_cancel']);

    Route::post('/customer_order_return', [AppUserController::class, 'customer_order_return']);
    Route::get('/get_my_order_return', [AppUserController::class, 'get_my_order_return']);
    Route::get('/order_return_details', [AppUserController::class, 'order_return_details']);
    Route::get('/order_return_listing', [AppUserController::class, 'order_return_listing']);
    Route::post('/mark_as_lifted', [AppUserController::class, 'mark_as_lifted']);

    Route::post('/sync_data', [AppUserController::class, 'SyncData']);
    Route::get('/get_expire_date', [AppUserController::class, 'get_expire_date']);

    Route::get('/get_todat_order', [AppUserController::class, 'get_todat_order']);

    Route::get('/version', [AppUserController::class, 'androidVersion']);
});
