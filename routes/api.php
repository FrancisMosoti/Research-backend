<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AbstractSubmissionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\UserController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register',[AuthController::class,'register']);
Route::post('/login',[AuthController::class,'login']);
Route::post('/forgot-password',
[PasswordResetController::class,'forgot']);
Route::get('/reset-password/{token}', function (Request $request, string $token) {
    return response()->json([
        'token' => $token,
        'email' => $request->query('email'),
    ]);
})->name('password.reset');
Route::get('/invite/accept/{token}', [InvitationController::class, 'show'])
    ->name('invitation.accept');
Route::post('/invite/accept/{token}',[InvitationController::class,'accept']);

Route::post(
    '/abstract-submissions',
    [AbstractSubmissionController::class, 'store']
);


Route::middleware('auth:sanctum')->group(function () {

Route::post('/logout',[AuthController::class,'logout']);
Route::post('/invite', [InvitationController::class, 'invite']);
Route::post('/invite/resend', [InvitationController::class, 'resend']);
Route::get('/invitations', [InvitationController::class, 'index']);

    Route::get('/users', [UserController::class, 'index']);

    Route::get(
        '/abstract-submissions/{id}',
        [AbstractSubmissionController::class, 'show']
    );
 Route::get(
        '/abstract-submissions',
        [AbstractSubmissionController::class, 'index']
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