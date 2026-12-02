
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\ShareBookController;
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

    // Book Password Management
    Route::put('/books/{book}/password',
        [BookController::class, 'updatePassword'])
        ->name('books.password.update');

    Route::delete('/books/{book}/password',
        [BookController::class, 'removePassword'])
        ->name('books.password.remove');

    // Unlock Book
    Route::get('/books/{book}/unlock',
        [BookController::class, 'showUnlock'])
        ->name('books.unlock');

    Route::post('/books/{book}/unlock',
        [BookController::class, 'unlock'])
        ->middleware('throttle:5,1')
        ->name('books.unlock.process');
    Route::patch('/books/{book}/pages',
        [BookController::class, 'updateTotalPages'])
        ->name('books.pages.update');

    Route::get('/books/{book}/thumbnail',
        [BookController::class, 'thumbnail'])
        ->name('books.thumbnail');
    // Download Book
    Route::get('/books/{book}/download',
        [BookController::class, 'download'])
        ->name('books.download');

    // Download Settings
    Route::patch('/books/{book}/download-settings',
        [BookController::class, 'updateDownloadSettings'])
        ->name('books.download.settings');

    // AUDIO HOTSPOTS

    Route::post('/books/{book}/audio',
        [BookController::class, 'storeAudio'])
        ->name('books.audio.store');

    Route::patch('/books/{book}/audio/{audio}/position',
        [BookController::class, 'updateAudioPosition'])
        ->name('books.audio.position');

    Route::get('/books/{book}/audio/{audio}/file',
        [BookController::class, 'audioFile'])
        ->name('books.audio.file');

    Route::delete('/books/{book}/audio/{audio}',
        [BookController::class, 'destroyAudio'])
        ->name('books.audio.destroy');
    Route::post('/books/{book}/video',
        [BookController::class, 'storeVideo'])
        ->name('books.video.store');

    Route::patch('/books/{book}/video/{video}',
        [BookController::class, 'updateVideoPosition'])
        ->name('books.video.update');

    Route::get('/books/{book}/video/{video}/file',
        [BookController::class, 'videoFile'])
        ->name('books.video.file');

    Route::delete('/books/{book}/video/{video}',
        [BookController::class, 'destroyVideo'])
        ->name('books.video.destroy');
    Route::patch(
        '/books/{book}/share',
        [ShareBookController::class, 'update']
    )->name('books.share.update');
});
// ============================
// SHARED FLIPBOOK ROUTES
// ============================

Route::group([
    'prefix' => 'share/{token}',
    'as' => 'share.',
    'where' => [
        'token' => '[a-f0-9]{64}',
    ],
], function () {

    Route::get(
        '/',
        [ShareBookController::class, 'show']
    )->name('show');

    Route::post(
        '/unlock',
        [ShareBookController::class, 'unlock']
    )->middleware('throttle:5,1')
        ->name('unlock');

    Route::get(
        '/file',
        [ShareBookController::class, 'file']
    )->name('file');

    Route::get(
        '/audio/{audio}',
        [ShareBookController::class, 'audio']
    )->name('audio');

    Route::get(
        '/video/{video}',
        [ShareBookController::class, 'video']
    )->name('video');

    Route::get(
        '/download',
        [ShareBookController::class, 'download']
    )->name('download');
});
// Compatibility redirect
Route::get('/home', function () {
    return redirect()->route('dashboard');
})->middleware('auth');
