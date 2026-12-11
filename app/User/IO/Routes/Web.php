<?php

use Illuminate\Support\Facades\Route;

Route::get('/user-accounts', function () {
    return view('welcome');
})->name('useraccounts.index');
