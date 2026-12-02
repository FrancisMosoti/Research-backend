<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AbstractSubmissionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post(
    '/abstract-submissions',
    [AbstractSubmissionController::class, 'store']
);

Route::get(
        '/abstract-submissions',
        [AbstractSubmissionController::class, 'index']
    );

Route::middleware('auth:sanctum')->group(function () {

    

    Route::get(
        '/abstract-submissions/{id}',
        [AbstractSubmissionController::class, 'show']
    );

    Route::patch(
        '/abstract-submissions/{id}/status',
        [AbstractSubmissionController::class, 'updateStatus']
    );

    Route::delete(
        '/abstract-submissions/{id}',
        [AbstractSubmissionController::class, 'destroy']
    );
});