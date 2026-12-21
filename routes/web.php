<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BookLoanController;
use App\Http\Controllers\MeetingGroupController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubmissionCommentController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\SubmissionMarkController;
use App\Http\Controllers\UserController;
use App\Models\BookLoan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    $openBookLoansCount = Auth::check()
        ? BookLoan::where('user_id', Auth::id())->whereNull('returned_at')->count()
        : 0;

    return view('welcome', compact('openBookLoansCount'));
})->name('welcome');


Route::get('/submission-response', function () {
    return view('submission-response');
});

Route::get('/create-submission', [SubmissionController::class, 'getCreateSubmissionView'])
    ->name('create.submission.view');

Route::get('/wochenplan', [MeetingGroupController::class, 'schedule'])->name('schedule.index');

Route::get('/impressum', function () {
    return view('impressum');
})->name('impressum');

Route::get('/datenschutz', function () {
    return view('datenschutz');
})->name('datenschutz');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'getAdminView'])->name('admin.view');

    Route::middleware('admin.module:submissions')->group(function () {
        Route::get('/admin/submissions', [SubmissionController::class, 'getAdminSubmissionView'])
            ->name('admin.submission.view');
        Route::delete('/admin/submissions/{submission}', [SubmissionController::class, 'destroy'])
            ->name('destroy.submission');
        Route::post('/admin/submissions/{submission}/mark', [SubmissionMarkController::class, 'toggle'])
            ->name('admin.submission.mark');
        Route::get('/admin/submissions/{submission}/comments', [SubmissionCommentController::class, 'index'])
            ->name('admin.submission.comments.index');
        Route::post('/admin/submissions/{submission}/comments', [SubmissionCommentController::class, 'store'])
            ->name('admin.submission.comments.store');
        Route::delete('/admin/submissions/{submission}/comments/{comment}', [SubmissionCommentController::class, 'destroy'])
            ->name('admin.submission.comments.destroy');
    });

    // Benutzerverwaltung
    Route::middleware('admin.module:users')->group(function () {
        Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users/{user}/toggle-admin', [UserController::class, 'toggleAdmin'])->name('admin.users.toggle-admin');
        Route::post('/admin/users/{user}/toggle-verification', [UserController::class, 'toggleVerification'])->name('admin.users.toggle-verification');
        Route::post('/admin/users/{user}/toggle-module', [UserController::class, 'toggleModuleAccess'])->name('admin.users.toggle-module');
        Route::delete('/admin/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
    });

    Route::middleware('admin.module:meeting_groups')->group(function () {
        Route::get('/admin/meeting-groups', [MeetingGroupController::class, 'index'])
            ->name('meeting-groups.index');
        Route::post('/admin/meeting-groups', [MeetingGroupController::class, 'store'])
            ->name('meeting-groups.store');
        Route::patch('/admin/meeting-groups/{meetingGroup}', [MeetingGroupController::class, 'update'])
            ->name('meeting-groups.update');
        Route::delete('/admin/meeting-groups/{meetingGroup}', [MeetingGroupController::class, 'destroy'])
            ->name('meeting-groups.destroy');
    });

    Route::middleware('admin.module:book_loans')->group(function () {
        Route::get('/admin/book-loans', [BookLoanController::class, 'adminIndex'])->name('admin.book-loans.index');
        Route::get('/admin/book-loans/history', [BookLoanController::class, 'adminHistory'])->name('admin.book-loans.history');
        Route::get('/admin/book-loans/{bookLoan}/photo/{type}', [BookLoanController::class, 'adminPhoto'])->name('admin.book-loans.photo');
    });
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/avatars/{filename}', [ProfileController::class, 'avatar'])->name('avatar');

Route::middleware(['auth', 'verified'])->prefix('buecher')->group(function () {
    Route::get('/', [BookLoanController::class, 'index'])->name('book-loans.index');
    Route::get('/titles', [BookLoanController::class, 'titleSuggestions'])->name('book-loans.titles');
    Route::post('/', [BookLoanController::class, 'store'])->name('book-loans.store');
    Route::post('/{bookLoan}/return', [BookLoanController::class, 'returnBook'])->name('book-loans.return');
    Route::get('/{bookLoan}/photo/{type}', [BookLoanController::class, 'photo'])->name('book-loans.photo');
});

require __DIR__.'/auth.php';
