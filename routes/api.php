<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SubmissionController;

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


Route::post('/submissions', [SubmissionController::class, 'store'])->name('store.submission');
// Note: the submission delete route lives in routes/web.php so it is covered by auth,
// the admin.module:submissions gate and CSRF protection.

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
