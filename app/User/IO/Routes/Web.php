<?php

use Illuminate\Support\Facades\Route;

Route::get('/user-accounts', function () {
    return view('welcome', ['page' => 'pages/UserAccounts/UserAccountsView', 'adminOnly' => true]);
})->name('useraccounts.index');
