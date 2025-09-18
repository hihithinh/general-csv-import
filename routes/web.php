<?php

use App\Http\Controllers\ClassController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return view('dashboard');
})->name('dashboard');

// Course Management Routes
Route::get('/faculties', [FacultyController::class, 'index'])->name('faculties.index');
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
Route::get('/students', [StudentController::class, 'index'])->name('students.index');

// Import Routes - 3-Step Import Workflow
Route::get('/import', [ImportController::class, 'index'])->name('import.index');
Route::get('/import/history', function () {
    return view('import.history');
})->name('import.history.view');
Route::get('/import/history/data', [ImportController::class, 'getHistory'])->name('import.history');
Route::post('/import/resume', [ImportController::class, 'resumeSession'])->name('import.resume');
Route::post('/import/upload', [ImportController::class, 'processUploadedCsv'])->name('import.upload');
Route::post('/import/script', [ImportController::class, 'generateScriptPlan'])->name('import.script');
Route::post('/import/execute', [ImportController::class, 'executeImport'])->name('import.execute');
Route::get('/import/status/{session_id}', [ImportController::class, 'getSessionStatus'])->name('import.status');
