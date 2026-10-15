<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

// Rende disponibili le pagine di accesso agli utenti non autenticati.
Route::middleware('guest')->group(function () {
    // Mostra la registrazione di un account.
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    // Gestisce la registrazione di un account.
    Route::post('register', [RegisteredUserController::class, 'store']);

    // Mostra l’accesso al portale.
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    // Gestisce l’accesso al portale.
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // Mostra il recupero della password.
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    // Gestisce il recupero della password.
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    // Mostra il modulo di nuova password con token.
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    // Gestisce la nuova password associata al token.
    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

// Richiede una sessione autenticata per le funzioni del portale.
Route::middleware('auth')->group(function () {
    // Mostra la richiesta di verifica dell’indirizzo email.
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    // Mostra la conferma firmata dell’indirizzo email.
    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // Gestisce l’invio del messaggio di verifica email.
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Mostra la conferma della password corrente.
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    // Gestisce la conferma della password corrente.
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    // Aggiorna la modifica della password.
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    // Gestisce la chiusura della sessione autenticata.
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
