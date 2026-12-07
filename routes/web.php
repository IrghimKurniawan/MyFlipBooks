<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\ShareBookController;
use App\Http\Controllers\Wrm\UserManagementController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuizSessionController;
use App\Http\Controllers\StudentQuizController;
use App\Http\Controllers\QuizPlayController;
use App\Http\Controllers\Wrm\WrmDashboardController;

/*
|--------------------------------------------------------------------------
| GUEST ROUTES
|--------------------------------------------------------------------------
*/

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


/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/dashboard', function () {

        return match (auth()->user()->role) {

            'wrm' => redirect()->route('wrm.dashboard'),

            'aa' => redirect()->route('aa.dashboard'),

            'pengajar' => redirect()->route('pengajar.dashboard'),

            'murid' => redirect()->route('murid.dashboard'),

            default => abort(403, 'Role tidak dikenali.'),

        };

    })->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');


    /*
    |--------------------------------------------------------------------------
    | WRM
    |--------------------------------------------------------------------------
    */

    Route::prefix('wrm')
        ->name('wrm.')
        ->middleware('role:wrm')
        ->group(function () {

            Route::get('/dashboard', [
                WrmDashboardController::class,
                'index'
            ])->name('dashboard');

            Route::get('/library-dashboard', [
                DashboardController::class,
                'index'
            ])->name('library.dashboard');

            Route::patch('/users/{account}/access', [
                UserManagementController::class,
                'updateAccess'
            ])->name('users.access');

            Route::resource('users', UserManagementController::class)
                ->except(['show'])
                ->parameters(['users' => 'account']);
        });


    /*
    |--------------------------------------------------------------------------
    | AA
    |--------------------------------------------------------------------------
    */

    Route::prefix('aa')
        ->name('aa.')
        ->middleware('role:aa')
        ->group(function () {

            Route::view('/dashboard', 'dashboards.aa')
                ->name('dashboard');
        });


    /*
    |--------------------------------------------------------------------------
    | PENGAJAR
    |--------------------------------------------------------------------------
    */

    Route::prefix('pengajar')
        ->name('pengajar.')
        ->middleware('role:pengajar')
        ->group(function () {

            Route::view('/dashboard', 'dashboards.pengajar')
                ->name('dashboard');
        });


    /*
    |--------------------------------------------------------------------------
    | MURID
    |--------------------------------------------------------------------------
    */

    /*
|--------------------------------------------------------------------------
| MURID ROUTES
|--------------------------------------------------------------------------
*/

    Route::prefix('murid')
        ->name('murid.')
        ->middleware('role:murid')
        ->group(function () {

            Route::view('/dashboard', 'dashboards.murid')
                ->name('dashboard');

            // DAFTAR QUIZ
    
            Route::get('/quizzes', [
                StudentQuizController::class,
                'index'
            ])->name('quizzes.index');

            // JOIN QUIZ
    
            Route::post('/quizzes/join', [
                StudentQuizController::class,
                'join'
            ])->middleware('throttle:10,1')
                ->name('quizzes.join');

            // PLAY QUIZ
    
            Route::get('/quizzes/{sessionId}/play', [
                QuizPlayController::class,
                'show'
            ])->whereNumber('sessionId')
                ->name('quizzes.play');

            // SUBMIT ANSWER
    
            Route::post('/quizzes/{sessionId}/answer', [
                QuizPlayController::class,
                'answer'
            ])->whereNumber('sessionId')
                ->name('quizzes.answer');

        });


    /*
    |--------------------------------------------------------------------------
    | QUIZ MANAGEMENT - NEW
    |--------------------------------------------------------------------------
    */

    /*
 |--------------------------------------------------------------------------
 | QUIZ MANAGEMENT
 |--------------------------------------------------------------------------
 */

    Route::middleware('role:wrm,aa,pengajar')
        ->group(function () {

            Route::resource('quizzes', QuizController::class);

            // HOST QUIZ
    
            Route::post('/quizzes/{quiz}/host', [
                QuizSessionController::class,
                'store'
            ])->name('quizzes.host');

            // HOST DASHBOARD
    
            Route::get('/quiz-sessions/{sessionId}', [
                QuizSessionController::class,
                'show'
            ])->whereNumber('sessionId')
                ->name('quiz-sessions.show');

            // START QUIZ
    
            Route::post('/quiz-sessions/{sessionId}/start', [
                QuizSessionController::class,
                'start'
            ])->whereNumber('sessionId')
                ->name('quiz-sessions.start');

        });



    /*
    |--------------------------------------------------------------------------
    | REKAPITULASI NILAI
    |--------------------------------------------------------------------------
    */

    Route::prefix('grades')
        ->name('grades.')
        ->middleware('role:wrm,aa,pengajar,murid')
        ->group(function () {

            // Daftar Nilai
    
            Route::get('/', [
                GradeController::class,
                'index'
            ])->name('index');


            // Export PDF
    
            Route::get('/export/pdf', [
                GradeController::class,
                'exportPdf'
            ])->name('export.pdf');


            // Tambah Nilai
    
            Route::post('/', [
                GradeController::class,
                'store'
            ])->middleware('role:wrm,aa')
                ->name('store');


            // Update Nilai
    
            Route::patch('/{grade}', [
                GradeController::class,
                'update'
            ])->middleware('role:wrm,aa,pengajar')
                ->name('update');

        });

    /*
    |--------------------------------------------------------------------------
    | FLIPBOOK MANAGEMENT
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:wrm')->group(function () {

        // BOOKS

        Route::resource('books', BookController::class);

        Route::get('/books/{book}/read', [
            BookController::class,
            'reader'
        ])->name('books.read');

        Route::get('/books/{book}/file', [
            BookController::class,
            'file'
        ])->name('books.file');

        Route::patch('/books/{book}/pages', [
            BookController::class,
            'updateTotalPages'
        ])->name('books.pages.update');

        Route::get('/books/{book}/thumbnail', [
            BookController::class,
            'thumbnail'
        ])->name('books.thumbnail');


        // FOLDERS

        Route::get('/folders', [
            FolderController::class,
            'index'
        ])->name('folders.index');

        Route::post('/folders', [
            FolderController::class,
            'store'
        ])->name('folders.store');

        Route::put('/folders/{folder}', [
            FolderController::class,
            'update'
        ])->name('folders.update');

        Route::delete('/folders/{folder}', [
            FolderController::class,
            'destroy'
        ])->name('folders.destroy');

        Route::get('/folders/{folder}', [
            FolderController::class,
            'show'
        ])->name('folders.show');


        // BOOK PASSWORD

        Route::put('/books/{book}/password', [
            BookController::class,
            'updatePassword'
        ])->name('books.password.update');

        Route::delete('/books/{book}/password', [
            BookController::class,
            'removePassword'
        ])->name('books.password.remove');


        // UNLOCK BOOK

        Route::get('/books/{book}/unlock', [
            BookController::class,
            'showUnlock'
        ])->name('books.unlock');

        Route::post('/books/{book}/unlock', [
            BookController::class,
            'unlock'
        ])->middleware('throttle:5,1')
            ->name('books.unlock.process');


        // DOWNLOAD

        Route::get('/books/{book}/download', [
            BookController::class,
            'download'
        ])->name('books.download');

        Route::patch('/books/{book}/download-settings', [
            BookController::class,
            'updateDownloadSettings'
        ])->name('books.download.settings');


        // AUDIO HOTSPOTS

        Route::post('/books/{book}/audio', [
            BookController::class,
            'storeAudio'
        ])->name('books.audio.store');

        Route::patch('/books/{book}/audio/{audio}/position', [
            BookController::class,
            'updateAudioPosition'
        ])->name('books.audio.position');

        Route::get('/books/{book}/audio/{audio}/file', [
            BookController::class,
            'audioFile'
        ])->name('books.audio.file');

        Route::delete('/books/{book}/audio/{audio}', [
            BookController::class,
            'destroyAudio'
        ])->name('books.audio.destroy');


        // VIDEO HOTSPOTS

        Route::post('/books/{book}/video', [
            BookController::class,
            'storeVideo'
        ])->name('books.video.store');

        Route::patch('/books/{book}/video/{video}/position', [
            BookController::class,
            'updateVideoPosition'
        ])->name('books.video.update');

        Route::get('/books/{book}/video/{video}/file', [
            BookController::class,
            'videoFile'
        ])->name('books.video.file');

        Route::delete('/books/{book}/video/{video}', [
            BookController::class,
            'destroyVideo'
        ])->name('books.video.destroy');


        // SHARE SETTINGS

        Route::patch('/books/{book}/share', [
            ShareBookController::class,
            'update'
        ])->name('books.share.update');

    });


    // COMPATIBILITY REDIRECT

    Route::get('/home', function () {

        return redirect()->route('dashboard');
    });

});


/*
|--------------------------------------------------------------------------
| PUBLIC SHARE ROUTES
|--------------------------------------------------------------------------
*/

Route::group([

    'prefix' => 'share/{token}',

    'as' => 'share.',

    'where' => [
        'token' => '[a-f0-9]{64}',
    ],

], function () {

    Route::get('/', [
        ShareBookController::class,
        'show'
    ])->name('show');

    Route::post('/unlock', [
        ShareBookController::class,
        'unlock'
    ])->middleware('throttle:5,1')
        ->name('unlock');

    Route::get('/file', [
        ShareBookController::class,
        'file'
    ])->name('file');

    Route::get('/audio/{audio}', [
        ShareBookController::class,
        'audio'
    ])->name('audio');

    Route::get('/video/{video}', [
        ShareBookController::class,
        'video'
    ])->name('video');

    Route::get('/download', [
        ShareBookController::class,
        'download'
    ])->name('download');

});
