<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => $request->user());
    Route::get('/profile', [ProfileController::class, 'admin']);

    Route::get('/dashboard', DashboardController::class);

    Route::apiResource('employees', EmployeeController::class)->except(['show']);

    Route::apiResource('departments', DepartmentController::class)->except(['show']);
    Route::apiResource('designations', DesignationController::class)->except(['show']);

    Route::apiResource('users', UserController::class)->except(['show']);

    Route::apiResource('holidays', HolidayController::class)->except(['show']);

    Route::apiResource('attendance', AttendanceController::class)->except(['show']);
    Route::post('/attendance/upload', [AttendanceController::class, 'upload']);
    Route::get('/attendance/imports/{id}/status', [AttendanceController::class, 'importStatus']);
    Route::get('/attendance/monthly-report', [AttendanceController::class, 'monthlyReport']);
    Route::post('/attendance/finalize-month', [AttendanceController::class, 'finalizedMonth']);

    Route::apiResource('leaves', LeaveController::class)
        ->except(['show'])
        ->parameters(['leaves' => 'leave']);
    Route::get('/leaves/balance', [LeaveController::class, 'LeaveBalance']);
    Route::post('/leaves/approval', [LeaveController::class, 'LeaveAuthorizer']);

    Route::get('/payrolls', [PayrollController::class, 'index']);
    Route::post('/payrolls', [PayrollController::class, 'store']);
    Route::post('/payrolls/generate', [PayrollController::class, 'generatePayroll']);

    Route::get('/reports', [ReportController::class, 'index']);
    Route::get('/reports/daily/{date?}', [ReportController::class, 'show']);
    Route::get('/reports/monthly/{month?}', [ReportController::class, 'monthlyReport']);
    Route::get('/reports/leave/{month?}', [ReportController::class, 'leaveMonthlyReport']);
    Route::get('/reports/late-hours/{dateRange?}', [ReportController::class, 'lateHoursReport']);
});
