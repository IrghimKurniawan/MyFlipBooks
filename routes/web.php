<?php

// ============================
// IMPORT CONTROLLERS
// ============================
use App\Http\Controllers\AccessAssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookAccessCodeController;
use App\Http\Controllers\BookAssignmentController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\Cpp\CppActivityLogController;
use App\Http\Controllers\Cpp\CppBookIsbnController;
use App\Http\Controllers\Cpp\CppBookStockController;
use App\Http\Controllers\Cpp\CppDashboardController;
use App\Http\Controllers\Cpp\CppGroupController;
use App\Http\Controllers\Cpp\CppShipmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardNotificationController;
use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\GuestSupportChatController;
use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\LearningBookController;
use App\Http\Controllers\MatchUpController;
use App\Http\Controllers\MinigameController;
use App\Http\Controllers\MuridDashboardController;
use App\Http\Controllers\MuridProfileController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuizEssayController;
use App\Http\Controllers\QuizPlayController;
use App\Http\Controllers\QuizSessionController;
use App\Http\Controllers\ShareBookController;
use App\Http\Controllers\StudentQuizController;
use App\Http\Controllers\SupportChatController;
use App\Http\Controllers\TeacherDashboardController;
use App\Http\Controllers\TeacherSurveyController;
use App\Http\Controllers\TeachingScheduleController;
use App\Http\Controllers\UnjumbleController;
use App\Http\Controllers\Wrm\CppGroupOptionController;
use App\Http\Controllers\Wrm\UserManagementController;
use App\Http\Controllers\Wrm\WrmDashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Cpp\CppBrotherPrintController;
use App\Http\Controllers\Spv\SpvDashboardController;
use App\Http\Controllers\Wrm\RoomController;
use App\Http\Controllers\Spv\SpvRoomController;

/*
|--------------------------------------------------------------------------
| GUEST ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/login', [AuthController::class, 'showLogin']);
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');
});

/*
|--------------------------------------------------------------------------
| GUEST SUPPORT CHAT
|--------------------------------------------------------------------------
*/

Route::prefix('guest-chat')
    ->name('guest-chat.')
    ->group(function () {
        // Pengunjung sebelum login
        Route::get('/', [GuestSupportChatController::class, 'state'])->name('state');
        Route::post('/start', [GuestSupportChatController::class, 'start'])
            ->middleware('throttle:5,1')
            ->name('start');
        Route::post('/message', [GuestSupportChatController::class, 'guestSend'])
            ->middleware('throttle:30,1')
            ->name('send');
        Route::post('/auth', [GuestSupportChatController::class, 'authGuest'])
            ->middleware('throttle:30,1')
            ->name('auth');

        // WRM dan AA
        Route::prefix('admin')
            ->name('admin.')
            ->middleware(['auth', 'active', 'role:wrm,aa'])
            ->group(function () {
            Route::view('/', 'guest-chat.index')->name('index');
            Route::get('/inbox', [GuestSupportChatController::class, 'inbox'])->name('inbox');
            Route::post('/auth', [GuestSupportChatController::class, 'authAdmin'])
                ->middleware('throttle:30,1')
                ->name('auth');
            Route::get('/{conversation}/messages', [GuestSupportChatController::class, 'adminMessages'])
                ->whereUuid('conversation')
                ->name('messages');
            Route::post('/{conversation}/messages', [GuestSupportChatController::class, 'adminSend'])
                ->whereUuid('conversation')
                ->middleware('throttle:30,1')
                ->name('send');
        });
    });

/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | PRINCECPP ROUTES
    |--------------------------------------------------------------------------
    */
    // ============================
// STOK BUKU - CPP & MARKETING
// ============================

    // ============================
// SPV ROUTES
// ============================

    Route::prefix('spv')
        ->name('spv.')
        ->middleware('role:spv')
        ->group(function () {

            Route::get('/dashboard', [SpvDashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/rooms', [SpvRoomController::class, 'index'])
                ->name('rooms.index');

        });

    Route::prefix('princecpp')
        ->name('princecpp.')
        ->middleware(
            'role:princecpp,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'
        )
        ->group(function () {

            Route::post(
                '/stocks/import',
                [CppBookStockController::class, 'import']
            )->name('stocks.import');

            Route::post(
                '/stocks/quick-scan',
                [CppBookStockController::class, 'quickScan']
            )->name('stocks.quick-scan');

            Route::resource('stocks', CppBookStockController::class)
                ->except(['show'])
                ->parameters(['stocks' => 'stock']);

        });
    Route::prefix('princecpp')
        ->name('princecpp.')
        ->middleware('role:princecpp')
        ->group(function () {
            // Dashboard
            Route::get('/dashboard', [CppDashboardController::class, 'index'])->name('dashboard');

            // Import Excel
    
            // CRUD Grup
            Route::resource('groups', CppGroupController::class)
                ->except(['show'])
                ->parameters(['groups' => 'group']);
                
            Route::post('/groups/generate-from-student/{recordId}', [CppGroupController::class, 'generateFromStudent'])
                ->whereNumber('recordId')
                ->name('groups.generate-from-student');

            Route::get('/activities', [CppActivityLogController::class, 'index'])
                ->name('activities.index');
            // Scan Barcode Cepat (Masuk / Keluar)
    
            // Master ISBN Buku
            Route::get('/isbns/lookup', [CppBookIsbnController::class, 'lookup'])
                ->name('isbns.lookup');
            Route::resource('isbns', CppBookIsbnController::class)
                ->except(['show'])
                ->parameters(['isbns' => 'isbn']);
            // Pengiriman Buku (otomatis terhubung ke stock_out Stok Buku)
            Route::patch('/shipments/{shipment}/status', [CppShipmentController::class, 'updateStatus'])
                ->name('shipments.status');
            Route::get('/shipments/{shipment}/slip', [CppShipmentController::class, 'slip'])
                ->whereNumber('shipment')
                ->name('shipments.slip');
            Route::patch('/shipments/{shipment}/slip-printed', [CppShipmentController::class, 'markSlipPrinted'])
                ->whereNumber('shipment')
                ->name('shipments.slip-printed');
            Route::patch('/shipments/{shipment}/code-packed', [CppShipmentController::class, 'toggleCodePacked'])
                ->whereNumber('shipment')
                ->name('shipments.code-packed');
            Route::post(
                '/shipments/{shipment}/send-ebook-email',
                [CppShipmentController::class, 'sendEbookEmail']
            )
                ->whereNumber('shipment')
                ->middleware('throttle:5,1')
                ->name('shipments.send-ebook-email');
            Route::post('/shipments/print-images', [
                CppBrotherPrintController::class,
                'store'
            ])->name('shipments.print-images.store');

            Route::delete('/shipments/print-images/{token}', [
                CppBrotherPrintController::class,
                'destroy'
            ])->whereUuid('token')
                ->name('shipments.print-images.destroy');
            Route::resource('shipments', CppShipmentController::class)
                ->except(['show'])
                ->parameters(['shipments' => 'shipment']);
            // Kalau berada di dalam Route::prefix('shipments')->name('shipments.'):
            Route::get('/labels/batch', [CppShipmentController::class, 'labelsBatch'])->name('labels-batch');
            Route::get('/slips/batch', [CppShipmentController::class, 'slipsBatch'])->name('slips-batch');
            Route::get('/{shipment}/label', [CppShipmentController::class, 'label'])->name('label');

            // ATAU kalau berada di dalam Route::prefix('princecpp')->name('princecpp.'):
            Route::get('/shipments/labels/batch', [CppShipmentController::class, 'labelsBatch'])->name('shipments.labels-batch');
            Route::get('/shipments/slips/batch', [CppShipmentController::class, 'slipsBatch'])->name('shipments.slips-batch');
            Route::get('/shipments/{shipment}/label', [CppShipmentController::class, 'label'])->name('shipments.label');
        });
    // Kode Akses Buku (WRM, AA, dan PrinceCPP)
    Route::prefix('book-access-codes')
        ->name('book-access-codes.')
        ->middleware('role:wrm,aa,princecpp')
        ->group(function () {
            Route::get('/', [BookAccessCodeController::class, 'index'])->name('index');
            Route::post('/', [BookAccessCodeController::class, 'store'])->name('store');
            Route::patch('/{codeId}/toggle', [BookAccessCodeController::class, 'toggle'])
                ->whereNumber('codeId')
                ->name('toggle');
            Route::delete('/{codeId}', [BookAccessCodeController::class, 'destroy'])
                ->whereNumber('codeId')
                ->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    Route::post('/notifications/{notificationId}/read', [DashboardNotificationController::class, 'read'])
        ->name('notifications.read');
    Route::post('/notifications/read-all', [DashboardNotificationController::class, 'readAll'])
        ->name('notifications.read-all');

    /*
    |--------------------------------------------------------------------------
    | LIVE CHAT BANTUAN
    |--------------------------------------------------------------------------
    */

    Route::prefix('support-chat')
        ->name('support-chat.')
        ->middleware('role:wrm,aa,pengajar,murid')
        ->group(function () {
            // Inbox WRM & AA
            Route::get('/', [SupportChatController::class, 'inbox'])
                ->middleware('role:wrm,aa')
                ->name('inbox');

            // Private WebSocket Authorization
            Route::post('/auth', [SupportChatController::class, 'authorizeChannel'])
                ->middleware('throttle:30,1')
                ->name('auth');

            // Ambil pesan
            Route::get('/{owner}', [SupportChatController::class, 'messages'])
                ->whereNumber('owner')
                ->name('messages');

            // Kirim pesan
            Route::post('/{owner}', [SupportChatController::class, 'store'])
                ->whereNumber('owner')
                ->middleware('throttle:30,1')
                ->name('store');
        });

    /*
    |--------------------------------------------------------------------------
    | HOMEWORK / PENGUMPULAN TUGAS
    |--------------------------------------------------------------------------
    */

    Route::prefix('homework')
        ->name('homework.')
        ->group(function () {
            // ROLE MURID
            Route::middleware('role:murid')->group(function () {
                Route::get('/student', [HomeworkController::class, 'studentIndex'])->name('student.index');
                Route::post('/student', [HomeworkController::class, 'store'])->name('student.store');
            });

            // ROLE PENGAJAR
            Route::middleware('role:pengajar')->group(function () {
                Route::get('/teacher', [HomeworkController::class, 'teacherIndex'])->name('teacher.index');
                Route::get('/teacher/{submission}', [HomeworkController::class, 'show'])
                    ->whereNumber('submission')
                    ->name('teacher.show');
                Route::patch('/teacher/{submission}', [HomeworkController::class, 'review'])
                    ->whereNumber('submission')
                    ->name('teacher.review');
            });

            // DOWNLOAD FILE TUGAS
            Route::get('/{submission}/download', [HomeworkController::class, 'download'])
                ->middleware('role:murid,pengajar')
                ->whereNumber('submission')
                ->name('download');
            Route::get('/grades', [HomeworkController::class, 'gradesIndex'])
                ->middleware('role:wrm,aa,pengajar,murid')
                ->name('grades.index');

            Route::patch('/grades/{submission}', [HomeworkController::class, 'gradeReviewed'])
                ->middleware('role:pengajar')
                ->whereNumber('submission')
                ->name('grades.update');
        });

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD REDIRECT
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', function () {
        return match (auth()->user()->role) {
            'wrm' => redirect()->route('wrm.dashboard'),
            'aa' => redirect()->route('aa.dashboard'),
            'pengajar' => redirect()->route('pengajar.dashboard'),
            'murid' => redirect()->route('murid.dashboard'),
            'princecpp' => redirect()->route('princecpp.dashboard'),
            'spv' => redirect()->route('spv.dashboard'),

            'manager_marketing',
            'marketing_so',
            'marketing_sc',
            'marketing_sosmed' => redirect()->route('marketing.dashboard'),

            default => abort(403, 'Role tidak dikenali.'),
        };
    })->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    /*
    |--------------------------------------------------------------------------
    | MARKETING
    |--------------------------------------------------------------------------
    */
    Route::prefix('marketing')
        ->name('marketing.')
        ->middleware('role:manager_marketing,marketing_so,marketing_sc,marketing_sosmed')
        ->group(function () {
            Route::get('/dashboard', [\App\Http\Controllers\Marketing\DashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/peserta-baru', [\App\Http\Controllers\Marketing\DashboardController::class, 'createStudentForm'])
                ->name('peserta-baru.create');
            Route::post('/peserta-baru', [\App\Http\Controllers\Marketing\DashboardController::class, 'storeStudentForm'])
                ->name('peserta-baru.store');
            Route::get('/peserta-baru/{id}/edit', [\App\Http\Controllers\Marketing\DashboardController::class, 'editStudentForm'])
                ->name('peserta-baru.edit');
            Route::put('/peserta-baru/{id}', [\App\Http\Controllers\Marketing\DashboardController::class, 'updateStudentForm'])
                ->name('peserta-baru.update');

            Route::get('/database/{category}', [\App\Http\Controllers\Marketing\DatabaseInputController::class, 'create'])
                ->name('database.index');
            Route::post('/database/{category}', [\App\Http\Controllers\Marketing\DatabaseInputController::class, 'store'])
                ->name('database.store');
            Route::post('/database/{category}/import', [\App\Http\Controllers\Marketing\DatabaseInputController::class, 'importExcel'])
                ->name('database.import');
            Route::delete('/database/{category}/batch', [\App\Http\Controllers\Marketing\DatabaseInputController::class, 'deleteBatch'])
                ->name('database.delete-batch');
            Route::post('/database/{category}/{recordId}/send', [\App\Http\Controllers\Marketing\DatabaseInputController::class, 'sendRecord'])
                ->whereNumber('recordId')
                ->name('database.send');
        });

    /*
    |--------------------------------------------------------------------------
    | WRM ROUTES
    |--------------------------------------------------------------------------
    */

    Route::prefix('wrm')
        ->name('wrm.')
        ->middleware('role:wrm')
        ->group(function () {
            // Dashboard WRM terbaru
            Route::get('/dashboard', [WrmDashboardController::class, 'index'])->name('dashboard');

            // Library Dashboard
            Route::get('/library-dashboard', [DashboardController::class, 'index'])->name('library.dashboard');

            Route::resource('cpp-group-options', CppGroupOptionController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['cpp-group-options' => 'option']);
            // MASTER DATA RUANGAN
    
            Route::resource('rooms', RoomController::class)
                ->only(['index', 'store', 'update', 'destroy']);
        });

    // Kelola Akses bersama; nama wrm.users.* dipertahankan untuk kompatibilitas.
    Route::prefix('wrm')
        ->name('wrm.')
        ->middleware('role:wrm,aa')
        ->group(function () {
            Route::patch('/users/{account}/access', [UserManagementController::class, 'updateAccess'])
                ->whereNumber('account')
                ->name('users.access');
            Route::post('/users/{account}/teachers', [UserManagementController::class, 'assignTeacher'])
                ->whereNumber('account')
                ->name('users.teacher.store');
            Route::delete('/users/{account}/teachers/{teacherId}', [UserManagementController::class, 'removeTeacher'])
                ->whereNumber(['account', 'teacherId'])
                ->name('users.teacher.destroy');
            Route::resource('users', UserManagementController::class)
                ->except(['show'])
                ->parameters(['users' => 'account']);
        });

    /*
    |--------------------------------------------------------------------------
    | AA ROUTES
    |--------------------------------------------------------------------------
    */

    Route::prefix('aa')
        ->name('aa.')
        ->middleware('role:aa')
        ->group(function () {
            Route::view('/dashboard', 'dashboards.aa')->name('dashboard');
        });

    /*
    |--------------------------------------------------------------------------
    | PENGAJAR ROUTES
    |--------------------------------------------------------------------------
    */

    Route::prefix('pengajar')
        ->name('pengajar.')
        ->middleware('role:pengajar')
        ->group(function () {
            Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
            Route::get('/jadwal', [TeachingScheduleController::class, 'teacherIndex'])->name('schedules.index');
            Route::put('/jadwal/{scheduleId}', [TeachingScheduleController::class, 'teacherUpdate'])
                ->whereNumber('scheduleId')
                ->name('schedules.update');
        });

    /*
    |--------------------------------------------------------------------------
    | JADWAL MENGAJAR (UPLOAD EXCEL/PDF, KALENDER AKADEMIK & KELOLA KALENDER)
    |--------------------------------------------------------------------------
    | WRM & AA ONLY
    |--------------------------------------------------------------------------
    */

    Route::prefix('schedules')
        ->name('schedules.')
        ->middleware('role:wrm,aa')
        ->group(function () {
            Route::get('/', [TeachingScheduleController::class, 'index'])->name('index');
            Route::post('/import', [TeachingScheduleController::class, 'import'])->name('import');

            // KALENDER AKADEMIK / HARI LIBUR NASIONAL (KHUSUS WRM)
            Route::middleware('role:wrm')->group(function () {
                Route::post('/holidays/import', [TeachingScheduleController::class, 'importHolidays'])->name('holidays.import');
                Route::post('/holidays', [TeachingScheduleController::class, 'storeHoliday'])->name('holidays.store');
                Route::put('/holidays/{id}', [TeachingScheduleController::class, 'updateHoliday'])
                    ->whereNumber('id')
                    ->name('holidays.update');
                Route::delete('/holidays/{id}', [TeachingScheduleController::class, 'destroyHoliday'])
                    ->whereNumber('id')
                    ->name('holidays.destroy');
            });

            Route::put('/jadwal/{id}', [TeachingScheduleController::class, 'update'])
                ->whereNumber('id')
                ->name('update');
            Route::delete('/teacher/{teacherId}', [TeachingScheduleController::class, 'clearTeacher'])
                ->whereNumber('teacherId')
                ->name('clear-teacher');
            Route::delete('/clear', [TeachingScheduleController::class, 'clearAll'])->name('clear');
            Route::delete('/{id}', [TeachingScheduleController::class, 'destroy'])
                ->whereNumber('id')
                ->name('destroy');
            Route::get(
                '/template',
                [TeachingScheduleController::class, 'downloadTemplate']
            )->name('template');
        });

    /*
    |--------------------------------------------------------------------------
    | ASSIGN AKSES
    |--------------------------------------------------------------------------
    | WRM & AA ONLY
    |--------------------------------------------------------------------------
    */

    Route::prefix('access-assignments')
        ->name('access-assignments.')
        ->middleware('role:wrm,aa')
        ->group(function () {
            Route::get('/teachers', [AccessAssignmentController::class, 'teachers'])->name('teachers');
            Route::get('/students', [AccessAssignmentController::class, 'students'])->name('students');
            Route::post('/{account}/teachers', [AccessAssignmentController::class, 'assignTeacher'])
                ->whereNumber('account')
                ->name('teacher.store');
            Route::delete('/{account}/teachers/{teacherId}', [AccessAssignmentController::class, 'removeTeacher'])
                ->whereNumber(['account', 'teacherId'])
                ->name('teacher.destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | MURID ROUTES
    |--------------------------------------------------------------------------
    */

    Route::prefix('murid')
        ->name('murid.')
        ->middleware('role:murid')
        ->group(function () {
            // Dashboard
            Route::get('/dashboard', [MuridDashboardController::class, 'index'])->name('dashboard');
            Route::get('/history', [MuridDashboardController::class, 'history'])->name('history');

            // Daftar Quiz
            Route::get('/quizzes', [StudentQuizController::class, 'index'])->name('quizzes.index');

            // Join Quiz
            Route::post('/quizzes/join', [StudentQuizController::class, 'join'])
                ->middleware('throttle:10,1')
                ->name('quizzes.join');

            // Play Quiz dan Lihat Hasil
            Route::get('/quizzes/{sessionId}/play', [QuizPlayController::class, 'show'])
                ->whereNumber('sessionId')
                ->name('quizzes.play');

            // Submit Jawaban
            Route::post('/quizzes/{sessionId}/answer', [QuizPlayController::class, 'answer'])
                ->whereNumber('sessionId')
                ->name('quizzes.answer');
            Route::get('/profile', [MuridProfileController::class, 'show'])
                ->name('profile');
            Route::get('/profile', [MuridProfileController::class, 'show'])->name('profile');
            Route::put('/profile', [MuridProfileController::class, 'update'])->name('profile.update');

        });

    /*
    |--------------------------------------------------------------------------
    | QUIZ MANAGEMENT
    |--------------------------------------------------------------------------
    | WRM, AA, PENGAJAR
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:wrm,aa,pengajar')->group(function () {
        // Bank Quiz & CRUD
        Route::resource('quizzes', QuizController::class);

        // Host Quiz
        Route::post('/quizzes/{quiz}/host', [QuizSessionController::class, 'store'])->name('quizzes.host');

        // Host Dashboard / Waiting Room
        Route::get('/quiz-sessions/{sessionId}', [QuizSessionController::class, 'show'])
            ->whereNumber('sessionId')
            ->name('quiz-sessions.show');

        // Start Quiz
        Route::post('/quiz-sessions/{sessionId}/start', [QuizSessionController::class, 'start'])
            ->whereNumber('sessionId')
            ->name('quiz-sessions.start');

        // Koreksi Essay
        Route::get('/quiz-sessions/{sessionId}/attempts/{attemptId}/essay', [QuizEssayController::class, 'show'])
            ->whereNumber(['sessionId', 'attemptId'])
            ->name('quiz-sessions.essay.show');

        Route::post('/quiz-sessions/{sessionId}/attempts/{attemptId}/essay', [QuizEssayController::class, 'store'])
            ->whereNumber(['sessionId', 'attemptId'])
            ->name('quiz-sessions.essay.store');
    });

    /*
    |--------------------------------------------------------------------------
    | REKAPITULASI NILAI
    |--------------------------------------------------------------------------
    | WRM, AA, PENGAJAR, MURID
    |--------------------------------------------------------------------------
    */

    Route::get('/quiz-grades', [GradeController::class, 'quizIndex'])
        ->middleware('role:wrm,aa,pengajar,murid')
        ->name('quiz-grades.index');

    Route::prefix('grades')
        ->name('grades.')
        ->middleware('role:wrm,aa,pengajar,murid')
        ->group(function () {
            Route::get('/', [GradeController::class, 'index'])->name('index');
            Route::get('/export/pdf', [GradeController::class, 'exportPdf'])->name('export.pdf');
            Route::post('/export/pdf', [GradeController::class, 'exportPdf'])
                ->middleware('role:wrm,aa,pengajar')
                ->name('export.pdf.details');
            Route::post('/', [GradeController::class, 'store'])
                ->middleware('role:wrm,aa')
                ->name('store');
            Route::patch('/{grade}', [GradeController::class, 'update'])
                ->middleware('role:wrm,aa,pengajar')
                ->name('update');
        });

    /*
    |--------------------------------------------------------------------------
    | ASSIGN BUKU
    |--------------------------------------------------------------------------
    | WRM, AA, PENGAJAR
    |--------------------------------------------------------------------------
    */

    Route::prefix('book-assignments')
        ->name('book-assignments.')
        ->middleware('role:wrm,aa,pengajar')
        ->group(function () {
            Route::get('/', [BookAssignmentController::class, 'index'])->name('index');
            Route::post('/', [BookAssignmentController::class, 'store'])->name('store');
            Route::patch('/{assignmentId}', [BookAssignmentController::class, 'update'])
                ->whereNumber('assignmentId')
                ->name('update');
            Route::delete('/{assignmentId}', [BookAssignmentController::class, 'destroy'])
                ->whereNumber('assignmentId')
                ->name('destroy');
        });
    /*
    |--------------------------------------------------------------------------
    | KODE AKSES BUKU (REDEEM CODE)
    |--------------------------------------------------------------------------
    */

    Route::post('/learning/books/redeem-code', [BookAccessCodeController::class, 'redeem'])
        ->middleware(['role:murid', 'throttle:10,1'])
        ->name('learning.books.redeem');

    /*
    |--------------------------------------------------------------------------
    | BUKU PEMBELAJARAN
    |--------------------------------------------------------------------------
    | WRM, AA, PENGAJAR, MURID
    |--------------------------------------------------------------------------
    */

    Route::prefix('learning/books')
        ->name('learning.books.')
        ->middleware('role:wrm,aa,pengajar,murid')
        ->group(function () {
            Route::get('/', [LearningBookController::class, 'index'])->name('index');
            Route::get('/{book}', [LearningBookController::class, 'show'])
                ->whereNumber('book')
                ->name('show');
            Route::post('/{book}/unlock', [LearningBookController::class, 'unlock'])
                ->whereNumber('book')
                ->middleware('throttle:5,1')
                ->name('unlock');
            Route::get('/{book}/file', [LearningBookController::class, 'file'])
                ->whereNumber('book')
                ->name('file');
            Route::get('/{book}/download', [LearningBookController::class, 'download'])
                ->whereNumber('book')
                ->name('download');
            Route::get('/{book}/audio/{hotspot}', [LearningBookController::class, 'audio'])
                ->whereNumber(['book', 'hotspot'])
                ->name('audio');
            Route::get('/{book}/video/{hotspot}', [LearningBookController::class, 'video'])
                ->whereNumber(['book', 'hotspot'])
                ->name('video');
            Route::get('/{book}/thumbnail', [LearningBookController::class, 'thumbnail'])->name('thumbnail');
        });

    /*
    |--------------------------------------------------------------------------
    | MINI GAMES
    |--------------------------------------------------------------------------
    */

    Route::get('/minigames', [MinigameController::class, 'index'])
        ->middleware('role:wrm,aa,pengajar,murid')
        ->name('minigames.index');

    // FLASHCARDS
    Route::prefix('minigames/flashcards')
        ->name('minigames.flashcards.')
        ->group(function () {
            Route::get('/', [FlashcardController::class, 'index'])
                ->middleware('role:wrm,aa,pengajar,murid')
                ->name('index');
            Route::get('/create', [FlashcardController::class, 'create'])
                ->middleware('role:wrm,aa,pengajar')
                ->name('create');
            Route::post('/', [FlashcardController::class, 'store'])
                ->middleware('role:wrm,aa,pengajar')
                ->name('store');
            Route::get('/{deck}/play', [FlashcardController::class, 'play'])
                ->whereNumber('deck')
                ->middleware('role:wrm,aa,pengajar,murid')
                ->name('play');
            Route::get('/{deck}/edit', [FlashcardController::class, 'edit'])
                ->whereNumber('deck')
                ->middleware('role:wrm,aa,pengajar')
                ->name('edit');
            Route::put('/{deck}', [FlashcardController::class, 'update'])
                ->whereNumber('deck')
                ->middleware('role:wrm,aa,pengajar')
                ->name('update');
            Route::delete('/{deck}', [FlashcardController::class, 'destroy'])
                ->whereNumber('deck')
                ->middleware('role:wrm,aa,pengajar')
                ->name('destroy');
        });

    // MATCH UP
    Route::prefix('minigames/match-up')
        ->name('minigames.match-up.')
        ->group(function () {
            Route::get('/', [MatchUpController::class, 'index'])
                ->middleware('role:wrm,aa,pengajar,murid')
                ->name('index');
            Route::get('/create', [MatchUpController::class, 'create'])
                ->middleware('role:wrm,aa,pengajar')
                ->name('create');
            Route::post('/', [MatchUpController::class, 'store'])
                ->middleware('role:wrm,aa,pengajar')
                ->name('store');
            Route::get('/{matchUpSet}/play', [MatchUpController::class, 'play'])
                ->whereNumber('matchUpSet')
                ->middleware('role:wrm,aa,pengajar,murid')
                ->name('play');
            Route::get('/{matchUpSet}/edit', [MatchUpController::class, 'edit'])
                ->whereNumber('matchUpSet')
                ->middleware('role:wrm,aa,pengajar')
                ->name('edit');
            Route::put('/{matchUpSet}', [MatchUpController::class, 'update'])
                ->whereNumber('matchUpSet')
                ->middleware('role:wrm,aa,pengajar')
                ->name('update');
            Route::delete('/{matchUpSet}', [MatchUpController::class, 'destroy'])
                ->whereNumber('matchUpSet')
                ->middleware('role:wrm,aa,pengajar')
                ->name('destroy');
        });

    // UNJUMBLE
    Route::prefix('minigames/unjumble')
        ->name('minigames.unjumble.')
        ->group(function () {
            Route::get('/', [UnjumbleController::class, 'index'])
                ->middleware('role:wrm,aa,pengajar,murid')
                ->name('index');
            Route::get('/create', [UnjumbleController::class, 'create'])
                ->middleware('role:wrm,aa,pengajar')
                ->name('create');
            Route::post('/', [UnjumbleController::class, 'store'])
                ->middleware('role:wrm,aa,pengajar')
                ->name('store');
            Route::get('/{unjumbleSet}/play', [UnjumbleController::class, 'play'])
                ->whereNumber('unjumbleSet')
                ->middleware('role:wrm,aa,pengajar,murid')
                ->name('play');
            Route::get('/{unjumbleSet}/edit', [UnjumbleController::class, 'edit'])
                ->whereNumber('unjumbleSet')
                ->middleware('role:wrm,aa,pengajar')
                ->name('edit');
            Route::put('/{unjumbleSet}', [UnjumbleController::class, 'update'])
                ->whereNumber('unjumbleSet')
                ->middleware('role:wrm,aa,pengajar')
                ->name('update');
            Route::delete('/{unjumbleSet}', [UnjumbleController::class, 'destroy'])
                ->whereNumber('unjumbleSet')
                ->middleware('role:wrm,aa,pengajar')
                ->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | LIBRARY MANAGEMENT / FLIPBOOK STUDIO
    |--------------------------------------------------------------------------
    | WRM ONLY
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:wrm')->group(function () {
        // BOOK CRUD
        Route::resource('books', BookController::class);

        // FLIPBOOK READER
        Route::get('/books/{book}/read', [BookController::class, 'reader'])->name('books.read');
        Route::get('/books/{book}/file', [BookController::class, 'file'])->name('books.file');
        Route::patch('/books/{book}/pages', [BookController::class, 'updateTotalPages'])->name('books.pages.update');
        Route::get('/books/{book}/thumbnail', [BookController::class, 'thumbnail'])->name('books.thumbnail');

        // FOLDER MANAGEMENT
        Route::get('/folders', [FolderController::class, 'index'])->name('folders.index');
        Route::post('/folders', [FolderController::class, 'store'])->name('folders.store');
        Route::put('/folders/{folder}', [FolderController::class, 'update'])->name('folders.update');
        Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->name('folders.destroy');
        Route::get('/folders/{folder}', [FolderController::class, 'show'])->name('folders.show');

        // BOOK PASSWORD
        Route::put('/books/{book}/password', [BookController::class, 'updatePassword'])->name('books.password.update');
        Route::delete('/books/{book}/password', [BookController::class, 'removePassword'])->name('books.password.remove');
        Route::get('/books/{book}/unlock', [BookController::class, 'showUnlock'])->name('books.unlock');
        Route::post('/books/{book}/unlock', [BookController::class, 'unlock'])
            ->middleware('throttle:5,1')
            ->name('books.unlock.process');

        // BOOK DOWNLOAD
        Route::get('/books/{book}/download', [BookController::class, 'download'])->name('books.download');
        Route::patch('/books/{book}/download-settings', [BookController::class, 'updateDownloadSettings'])->name('books.download.settings');

        // AUDIO HOTSPOT
        Route::post('/books/{book}/audio', [BookController::class, 'storeAudio'])->name('books.audio.store');
        Route::patch('/books/{book}/audio/{audio}/position', [BookController::class, 'updateAudioPosition'])->name('books.audio.position');
        Route::get('/books/{book}/audio/{audio}/file', [BookController::class, 'audioFile'])->name('books.audio.file');
        Route::delete('/books/{book}/audio/{audio}', [BookController::class, 'destroyAudio'])->name('books.audio.destroy');

        // VIDEO HOTSPOT
        Route::post('/books/{book}/video', [BookController::class, 'storeVideo'])->name('books.video.store');
        Route::patch('/books/{book}/video/{video}/position', [BookController::class, 'updateVideoPosition'])->name('books.video.update');
        Route::get('/books/{book}/video/{video}/file', [BookController::class, 'videoFile'])->name('books.video.file');
        Route::delete('/books/{book}/video/{video}', [BookController::class, 'destroyVideo'])->name('books.video.destroy');

        // SHARE BOOK SETTINGS
        Route::patch('/books/{book}/share', [ShareBookController::class, 'update'])->name('books.share.update');
    });

    /*
    |--------------------------------------------------------------------------
    | HOME REDIRECT
    |--------------------------------------------------------------------------
    */

    Route::get('/home', function () {
        return redirect()->route('dashboard');
    });
});

/*
|--------------------------------------------------------------------------
| PUBLIC SHARE BOOK
|--------------------------------------------------------------------------
| Tidak memerlukan login.
| Tetap menggunakan share token dan password buku.
|--------------------------------------------------------------------------
*/

Route::group([
    'prefix' => 'share/{token}',
    'as' => 'share.',
    'where' => [
        'token' => '[a-f0-9]{64}',
    ],
], function () {
    // Shared Reader
    Route::get('/', [ShareBookController::class, 'show'])->name('show');

    // Unlock Shared Book
    Route::post('/unlock', [ShareBookController::class, 'unlock'])
        ->middleware('throttle:5,1')
        ->name('unlock');

    // Shared PDF
    Route::get('/file', [ShareBookController::class, 'file'])->name('file');

    // Shared Audio
    Route::get('/audio/{audio}', [ShareBookController::class, 'audio'])->name('audio');

    // Shared Video
    Route::get('/video/{video}', [ShareBookController::class, 'video'])->name('video');

    // Shared Download
    Route::get('/download', [ShareBookController::class, 'download'])->name('download');
});

/*
|--------------------------------------------------------------------------
| TEACHER SURVEYS
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/murid/surveys/create', [TeacherSurveyController::class, 'create'])->name('murid.surveys.create');
    Route::post('/murid/surveys', [TeacherSurveyController::class, 'store'])->name('murid.surveys.store');
    Route::get('/surveys', [TeacherSurveyController::class, 'index'])->name('surveys.index');
});


Route::prefix('sc-marketing')
    ->name('sc-marketing.')
    ->middleware(['auth', 'role:marketing_sc,manager_marketing'])
    ->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Marketing\ScDashboardController::class, 'index'])
            ->name('dashboard');
        Route::patch('/peserta-baru/{id}/send-manager', [\App\Http\Controllers\Marketing\ScDashboardController::class, 'sendToManager'])
            ->name('peserta-baru.send-manager');
    });
