<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PaymentController;

// MyFatoorah Payment Routes
Route::prefix('myfatoorah')->group(function () {
    Route::post('/create-payment', [PaymentController::class, 'createMyFatoorahPayment']);
    Route::post('/callback', [PaymentController::class, 'myFatoorahCallback']);
    Route::post('/error', [PaymentController::class, 'myFatoorahError']);
});
