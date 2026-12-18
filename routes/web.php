<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\PublicShareAssetController;
use App\Livewire\Explorer;
use App\Livewire\PublicShare;
use App\Livewire\Trash;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/', fn () => redirect()->route('drive'));
    Route::get('/drive/{folder?}', Explorer::class)->whereNumber('folder')->name('drive');
    Route::get('/trash', Trash::class)->name('trash');
    Route::get('/files/{file}/content', [PrivateFileController::class, 'show'])->whereNumber('file')->name('files.show');
    Route::get('/files/{file}/thumbnail', [PrivateFileController::class, 'thumbnail'])->whereNumber('file')->name('files.thumbnail');
    Route::get('/files/{file}/download', [PrivateFileController::class, 'download'])->whereNumber('file')->name('files.download');
    Route::get('/folders/{folder}/download', [PrivateFileController::class, 'archive'])->whereNumber('folder')->name('folders.download');
});

Route::get('/s/{token}', PublicShare::class)->where('token', '[A-Za-z0-9]{64}')->name('shares.show');
Route::get('/s/{token}/files/{file}/content', [PublicShareAssetController::class, 'show'])->where(['token' => '[A-Za-z0-9]{64}', 'file' => '[0-9]+'])->name('shares.files.show');
Route::get('/s/{token}/files/{file}/thumbnail', [PublicShareAssetController::class, 'thumbnail'])->where(['token' => '[A-Za-z0-9]{64}', 'file' => '[0-9]+'])->name('shares.files.thumbnail');
Route::get('/s/{token}/files/{file}/download', [PublicShareAssetController::class, 'download'])->where(['token' => '[A-Za-z0-9]{64}', 'file' => '[0-9]+'])->name('shares.files.download');
