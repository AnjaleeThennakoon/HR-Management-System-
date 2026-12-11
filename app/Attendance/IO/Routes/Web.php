<?php

use Illuminate\Support\Facades\Route;

Route::get('/attendance', function () {
    return view('welcome', ['page' => 'pages/Attendance/AttendanceView']);
})->name('attendance.index');

Route::get('/attendance/monthly-report', function () {
    return view('welcome', ['page' => 'pages/Attendance/MonthlyAttendanceReport', 'adminOnly' => true]);
})->name('attendance.monthly-report');
