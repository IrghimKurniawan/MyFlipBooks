
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FolderController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::middleware('guest')->group(function () {

    Route::get('/', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::get('/login', [AuthController::class, 'showLogin']);

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.process');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Books
    Route::resource('books', BookController::class);

    Route::get('/books/{book}/read', [BookController::class, 'reader'])
        ->name('books.read');

    Route::get('/books/{book}/file', [BookController::class, 'file'])
        ->name('books.file');

    // Folders
    Route::get('/folders', [FolderController::class, 'index'])
        ->name('folders.index');

    Route::post('/folders', [FolderController::class, 'store'])
        ->name('folders.store');

    Route::put('/folders/{folder}', [FolderController::class, 'update'])
        ->name('folders.update');

    Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])
        ->name('folders.destroy');

    Route::get('/folders/{folder}', [FolderController::class, 'show'])
        ->name('folders.show');
});

// Compatibility redirect
Route::get('/home', function () {
    return redirect()->route('dashboard');
})->middleware('auth');
