<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('schedule.index'));
    Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedule.index');
    Route::post('/jadwal/cell', [ScheduleController::class, 'updateCell'])->name('schedule.cell');
    Route::post('/jadwal/generate', [ScheduleController::class, 'generate'])->name('schedule.generate');
    Route::post('/jadwal/clear', [ScheduleController::class, 'clearBulk'])->name('schedule.clear');
    Route::post('/jadwal/bulk', [ScheduleController::class, 'fillBulk'])->name('schedule.bulk');
    Route::get('/jadwal/audit', [ScheduleController::class, 'audit'])->name('schedule.audit');
    Route::get('/jadwal/export', [ScheduleController::class, 'export'])->name('schedule.export');
    Route::get('/pegawai', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/pegawai', [EmployeeController::class, 'store'])->name('employees.store');
    Route::put('/pegawai/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::patch('/pegawai/{employee}/toggle', [EmployeeController::class, 'toggle'])->name('employees.toggle');
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan/ruangan', [SettingsController::class, 'updateRoom'])->name('settings.room');
    Route::post('/pengaturan/user', [SettingsController::class, 'storeUser'])->name('settings.user');
});
