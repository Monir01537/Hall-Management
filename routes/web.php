<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    // single entry point after login/registration: send each role to its own dashboard
    Route::get('/dashboard', fn () => redirect()->route(auth()->user()->role.'.dashboard'))->name('dashboard');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // halls, rooms, seats (halls are never deleted: rooms and history depend on them)
        Route::resource('halls', Admin\HallController::class)->except('destroy');
        Route::post('halls/{hall}/rooms', [Admin\RoomController::class, 'store'])->name('rooms.store');
        Route::patch('seats/{seat}', [Admin\SeatController::class, 'update'])->name('seats.update');
        Route::patch('allocations/{allocation}/end', [Admin\AllocationController::class, 'end'])->name('allocations.end');

        // seat applications: review, approve (= allocate), reject
        Route::get('applications', [Admin\ApplicationController::class, 'index'])->name('applications.index');
        Route::get('applications/{application}', [Admin\ApplicationController::class, 'show'])->name('applications.show');
        Route::post('applications/{application}/approve', [Admin\ApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('applications/{application}/reject', [Admin\ApplicationController::class, 'reject'])->name('applications.reject');

        // meals: weekly menu, publish a day, remove an unbooked meal; dining counter
        Route::get('meals', [Admin\MealController::class, 'index'])->name('meals.index');
        Route::post('meals', [Admin\MealController::class, 'store'])->name('meals.store');
        Route::delete('meals/{meal}', [Admin\MealController::class, 'destroy'])->name('meals.destroy');
        Route::get('counter', [Admin\CounterController::class, 'show'])->name('counter.show');
        Route::post('counter', [Admin\CounterController::class, 'serve'])->name('counter.serve');

        // students, billing (stored procedure), payments + receipts
        Route::get('students', [Admin\StudentController::class, 'index'])->name('students.index');
        Route::get('students/{student}', [Admin\StudentController::class, 'show'])->name('students.show');
        Route::get('billing', [Admin\BillingController::class, 'index'])->name('billing.index');
        Route::post('billing', [Admin\BillingController::class, 'generate'])->name('billing.generate');
        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('payments', [Admin\PaymentController::class, 'store'])->name('payments.store');
        Route::get('payments/{payment}', [Admin\PaymentController::class, 'show'])->name('payments.show');

        // complaints, guest register, reports
        Route::get('complaints', [Admin\ComplaintController::class, 'index'])->name('complaints.index');
        Route::patch('complaints/{complaint}', [Admin\ComplaintController::class, 'update'])->name('complaints.update');
        Route::get('guests', [Admin\GuestController::class, 'index'])->name('guests.index');
        Route::post('guests', [Admin\GuestController::class, 'store'])->name('guests.store');
        Route::patch('guests/{guest}/checkout', [Admin\GuestController::class, 'checkout'])->name('guests.checkout');
        Route::get('reports', Admin\ReportController::class)->name('reports');
    });

    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/', Student\DashboardController::class)->name('dashboard');
        Route::get('application', [Student\SeatApplicationController::class, 'create'])->name('application.create');
        Route::post('application', [Student\SeatApplicationController::class, 'store'])->name('application.store');
        Route::get('meals', [Student\MealController::class, 'index'])->name('meals.index');
        Route::post('meals/{meal}/token', [Student\MealController::class, 'book'])->name('meals.book');
        Route::delete('meals/{meal}/token', [Student\MealController::class, 'cancel'])->name('meals.cancel');
        Route::get('account', Student\AccountController::class)->name('account');
        Route::get('complaints', [Student\ComplaintController::class, 'index'])->name('complaints.index');
        Route::post('complaints', [Student\ComplaintController::class, 'store'])->name('complaints.store');
        Route::get('guests', Student\GuestController::class)->name('guests');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
