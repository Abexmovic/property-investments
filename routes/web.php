<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/properties', 'properties.index')->name('properties.index');
Route::get('/properties/{id}', fn (string $id) => view('properties.show', ['propertyId' => $id]))
    ->whereNumber('id')
    ->name('properties.show');
Route::view('/wallet', 'wallet.index')->name('wallet.index');
Route::view('/investments', 'investments.index')->name('investments.index');
Route::view('/admin/properties', 'admin.properties')->name('admin.properties');
