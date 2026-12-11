<?php

use Illuminate\Support\Facades\Route;

Route::get('/designations', function () {
    return view('welcome', ['page' => 'pages/Designations/DesignationView', 'adminOnly' => true]);
})->name('designations.index');
