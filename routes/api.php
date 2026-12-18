<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\ForgetPasswordController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\SectionController;
use Illuminate\Support\Facades\Route;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');



Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::middleware(['auth:sanctum', 'role:teacher,admin'])->group(function () {

    Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
    Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
    Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');


    Route::post('/courses/{course}/sections', [SectionController::class, 'store'])->name('section.store');
    Route::put('/sections/{section}', [SectionController::class, 'update'])->name('section.update');
    Route::delete('/sections/{section}', [SectionController::class, 'destroy'])->name('section.destroy');


    Route::post('/sections/{section}/lessons', [LessonController::class, 'store'])->name('lesson.store');
    Route::put('/lessons/{lesson}', [LessonController::class, 'update'])->name('lessons.update');
    Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy'])->name('lessons.destroy');

    Route::post('/courses/{course}/grant-access', [EnrollmentController::class, 'grantAccess'])->name('enrollment.grant');
});

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])->name('dashboard.admin');
});

Route::middleware(['auth:sanctum', 'role:teacher'])->group(function () {
    Route::get('/teacher/dashboard', [DashboardController::class, 'teacher'])->name('dashboard.teacher');
});

Route::middleware(['auth:sanctum', 'role:student'])->group(function () {
    Route::post('/courses/{course}/enroll', [EnrollmentController::class, 'store'])->name('enrollment.store');

    Route::get('/student/dashboard', [DashboardController::class, 'student'])->name('dashboard.student');
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/courses/{course}/sections', [SectionController::class, 'index'])->name('section.index');

    Route::get('/sections/{section}/lessons', [LessonController::class, 'index'])->name('lesson.index');

    Route::get('/lessons/{lesson}/video', [LessonController::class, 'downloadVideo'])->name('downloadVideo');

    Route::get('/lessons/{lesson}/file', [LessonController::class, 'downloadFile'])->name('downloadFile');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/verify-email', [AuthController::class, 'verifyEmail'])->name('verifyEmail');
Route::post('/login', [AuthController::class, 'login'])->name('login');




Route::post('/forget-password', [ForgetPasswordController::class, 'forgetPassword'])->name('forget.password');
Route::post('/reset-password', [ForgetPasswordController::class, 'resetPassword'])->name('reset.password');

Route::get('/courses/{course}', [CourseController::class, 'show'])->name('course.show');
