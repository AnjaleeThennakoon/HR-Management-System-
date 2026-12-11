<?php

use Illuminate\Support\Facades\Route;

Route::get('/leaves', function () {
    return view('welcome', ['page' => 'pages/Leaves/LeavesView']);
})->name('leaves.index');
