<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\LabController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\RepairController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// หน้าสาธารณะ
Route::get('/', [LabController::class, 'home'])->name('home');
Route::get('/labs/{lab}', [LabController::class, 'show'])->name('labs.show');
Route::get('/labs/{lab}/equipment', [EquipmentController::class, 'index'])->name('equipment.index');
Route::get('/equipment/{equipment}', [EquipmentController::class, 'show'])
    ->whereNumber('equipment')->name('equipment.show');   // หน้าปลายทางของ QR Code

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ผู้ใช้ที่ login แล้ว
Route::middleware('auth')->group(function () {
    Route::post('/equipment/{equipment}/borrow', [BorrowingController::class, 'store'])->name('borrowings.store');
    Route::get('/my-borrowings', [BorrowingController::class, 'mine'])->name('borrowings.mine');
    Route::post('/borrowings/{borrowing}/cancel', [BorrowingController::class, 'cancel'])->name('borrowings.cancel');
    Route::get('/borrowings/{borrowing}/pdf', [BorrowingController::class, 'pdf'])->name('borrowings.pdf');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// เฉพาะ admin (ไม่มี route ลบเครื่องมือ)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/labs/{lab}/edit', [LabController::class, 'edit'])->name('labs.edit');
    Route::put('/labs/{lab}', [LabController::class, 'update'])->name('labs.update');

    Route::post('/labs/{lab}/equipment/import', [EquipmentController::class, 'import'])->name('equipment.import');
    Route::get('/labs/{lab}/equipment/create', [EquipmentController::class, 'create'])->name('equipment.create');
    Route::post('/labs/{lab}/equipment', [EquipmentController::class, 'store'])->name('equipment.store');
    Route::get('/equipment/{equipment}/edit', [EquipmentController::class, 'edit'])->name('equipment.edit');
    Route::put('/equipment/{equipment}', [EquipmentController::class, 'update'])->name('equipment.update');
    Route::post('/equipment/{equipment}/toggle-hide', [EquipmentController::class, 'toggleVisibility'])->name('equipment.toggle-hide');

    Route::post('/equipment/{equipment}/repairs', [RepairController::class, 'store'])->name('repairs.store');
    Route::put('/repairs/{repair}', [RepairController::class, 'update'])->name('repairs.update');

    Route::post('/borrowings/{borrowing}/approve', [BorrowingController::class, 'approve'])->name('borrowings.approve');
    Route::post('/borrowings/{borrowing}/reject', [BorrowingController::class, 'reject'])->name('borrowings.reject');
    Route::post('/borrowings/{borrowing}/pickup', [BorrowingController::class, 'pickup'])->name('borrowings.pickup');
    Route::post('/borrowings/{borrowing}/return', [BorrowingController::class, 'returnItem'])->name('borrowings.return');

    Route::get('/equipment/{equipment}/qr', [QrController::class, 'single'])->name('qr.single');
    Route::get('/labs/{lab}/qr-labels', [QrController::class, 'labels'])->name('qr.labels');

    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/reports/export', [ReportController::class, 'export'])->name('reports.export');

});
