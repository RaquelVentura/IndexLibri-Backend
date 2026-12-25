<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CoverController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\ReaderController;
use App\Http\Controllers\Api\SuggestionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::get('/libros-de-bienvenida', [SuggestionController::class, 'welcome']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{book}', [BookController::class, 'show']);
    Route::get('/categories', [CategoryController::class, 'index']);

    Route::post('/categories/{category}/visita', [SuggestionController::class, 'visit']);
    Route::get('/sugerencias', [SuggestionController::class, 'index']);

    Route::get('/loans', [LoanController::class, 'index']);
    Route::post('/loans', [LoanController::class, 'store']);

    Route::middleware('role:administrador,encargado')->group(function () {
        Route::post('/books', [BookController::class, 'store']);
        Route::put('/books/{book}', [BookController::class, 'update']);
        Route::delete('/books/{book}', [BookController::class, 'destroy']);

        Route::post('/books/{book}/portada', [CoverController::class, 'store']);
        Route::delete('/books/{book}/portada', [CoverController::class, 'destroy']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        Route::get('/clientes', [UserController::class, 'clients']);
        Route::get('/clientes/{user}/historial', [ReaderController::class, 'show']);
        Route::put('/clientes/{user}/historial', [ReaderController::class, 'update']);

        Route::get('/books/{book}/ultimo-estado', [LoanController::class, 'lastCondition']);

        Route::post('/loans/{loan}/devolver', [LoanController::class, 'returnLoan']);
        Route::post('/loans/{loan}/aprobar', [LoanController::class, 'approve']);
        Route::post('/loans/{loan}/rechazar', [LoanController::class, 'reject']);
    });

    Route::middleware('role:administrador')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
    });
});
