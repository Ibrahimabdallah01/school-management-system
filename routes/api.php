<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Student\StudentController;
use App\Http\Controllers\Api\V1\Teacher\TeacherController;
use App\Http\Controllers\Api\V1\Academic\AcademicYearController;
use App\Http\Controllers\Api\V1\Academic\ClassRoomController;
use App\Http\Controllers\Api\V1\Academic\SectionController;
use App\Http\Controllers\Api\V1\Academic\SubjectController;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────────
Route::prefix('v1/auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

// ── Protected ─────────────────────────────────────────────────
Route::prefix('v1')->middleware([
    'auth:sanctum',
    'school.scope',
    'school.subscription',
])->group(function () {

    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me',      [AuthController::class, 'me']);

    // ── Students ──────────────────────────────────────────────
    Route::post  ('students/promote',          [StudentController::class, 'promote']);
    Route::get   ('students',                  [StudentController::class, 'index']);
    Route::post  ('students',                  [StudentController::class, 'store']);
    Route::get   ('students/{id}',             [StudentController::class, 'show']);
    Route::put   ('students/{id}',             [StudentController::class, 'update']);
    Route::delete('students/{id}',             [StudentController::class, 'destroy']);

    // ── Teachers ──────────────────────────────────────────────
    Route::get   ('teachers',                        [TeacherController::class, 'index']);
    Route::post  ('teachers',                        [TeacherController::class, 'store']);
    Route::get   ('teachers/{id}',                   [TeacherController::class, 'show']);
    Route::put   ('teachers/{id}',                   [TeacherController::class, 'update']);
    Route::delete('teachers/{id}',                   [TeacherController::class, 'destroy']);
    Route::post  ('teachers/{id}/assign-class',      [TeacherController::class, 'assignClass']);
    Route::post  ('teachers/{id}/assign-subject',    [TeacherController::class, 'assignSubject']);

    // ── Academic Years ────────────────────────────────────────
    Route::get   ('academic-years',            [AcademicYearController::class, 'index']);
    Route::post  ('academic-years',            [AcademicYearController::class, 'store']);
    Route::get   ('academic-years/{id}',       [AcademicYearController::class, 'show']);
    Route::put   ('academic-years/{id}',       [AcademicYearController::class, 'update']);
    Route::delete('academic-years/{id}',       [AcademicYearController::class, 'destroy']);

    // ── Classes ───────────────────────────────────────────────
    Route::get   ('classes',                   [ClassRoomController::class, 'index']);
    Route::post  ('classes',                   [ClassRoomController::class, 'store']);
    Route::get   ('classes/{id}',              [ClassRoomController::class, 'show']);
    Route::put   ('classes/{id}',              [ClassRoomController::class, 'update']);
    Route::delete('classes/{id}',              [ClassRoomController::class, 'destroy']);

    // ── Sections ──────────────────────────────────────────────
    Route::get   ('sections',                  [SectionController::class, 'index']);
    Route::post  ('sections',                  [SectionController::class, 'store']);
    Route::get   ('sections/{id}',             [SectionController::class, 'show']);
    Route::put   ('sections/{id}',             [SectionController::class, 'update']);
    Route::delete('sections/{id}',             [SectionController::class, 'destroy']);

    // ── Subjects ──────────────────────────────────────────────
    Route::get   ('subjects',                  [SubjectController::class, 'index']);
    Route::post  ('subjects',                  [SubjectController::class, 'store']);
    Route::get   ('subjects/{id}',             [SubjectController::class, 'show']);
    Route::put   ('subjects/{id}',             [SubjectController::class, 'update']);
    Route::delete('subjects/{id}',             [SubjectController::class, 'destroy']);
    Route::post  ('subjects/{id}/assign-class',[SubjectController::class, 'assignToClass']);

});
