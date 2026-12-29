<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ChatController::class, 'index'])->name('home');
Route::view('/about', 'about')->name('about');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');
Route::get('/chat', [ChatController::class, 'index'])->name('chat');
Route::post('/chat', [ChatController::class, 'send'])->middleware('throttle:12,1')->name('chat.send');
Route::post('/chat/{conversation}/rename', [ChatController::class, 'rename'])->name('chat.rename');
Route::delete('/chat/{conversation}', [ChatController::class, 'delete'])->name('chat.delete');
Route::post('/chat/{conversation}/regenerate', [ChatController::class, 'regenerate'])->middleware('throttle:12,1')->name('chat.regenerate');
Route::post('/chat/{conversation}/messages/{message}/refresh-sources', [ChatController::class, 'refreshSources'])->whereNumber('message')->middleware('throttle:12,1')->name('chat.refresh-sources');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('google.redirect');
    Route::get('/forgot-password', [PasswordController::class,'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class,'send'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class,'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class,'reset'])->name('password.update');
});
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('google.callback');
Route::post('/profile/connect-google', [GoogleAuthController::class, 'link'])->middleware(['auth','throttle:20,1'])->name('google.link');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/profile', [ProfileController::class,'edit'])->middleware('auth')->name('profile.edit');
Route::put('/profile', [ProfileController::class,'update'])->middleware('auth')->name('profile.update');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::put('/settings', [AdminController::class, 'updateSettings']);
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users/{user}/block', [AdminController::class, 'toggleBlock'])->name('users.block');
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');
    Route::get('/conversations', [AdminController::class, 'conversations'])->name('conversations');
    Route::delete('/conversations/{conversation}', [AdminController::class, 'deleteConversation'])->name('conversations.delete');
});

Route::fallback(fn () => response()->view('errors.404', [], 404));
