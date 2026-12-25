<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PartnerPortalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', [HomeController::class, 'index'])->name('welcome');
Route::get('/register', [RegisterController::class, 'create'])->name('register');

Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::get('/cetak', [OrderController::class, 'create'])->middleware('auth')->name('cetak');
Route::view('/tentang-kami', 'tentang-kami')->name('tentang-kami');
Route::middleware('auth')->group(function () {
    Route::get('/pesanan/{order}/chat', [ChatController::class, 'show'])->name('orders.chat');
    Route::post('/pesanan/{order}/chat', [ChatController::class, 'store'])->name('chat.store');
    Route::get('/chat/{chatRoom}', [ChatController::class, 'showRoom'])->name('chat.room');
    Route::post('/chat/{chatRoom}/pesan', [ChatController::class, 'storeRoom'])->name('chat.room.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::get('/partners', [PartnerController::class, 'index'])->name('partners.index');
    Route::get('/partners/{partner}/edit', [PartnerController::class, 'edit'])->name('partners.edit');
    Route::put('/partners/{partner}', [PartnerController::class, 'update'])->name('partners.update');
    Route::post('/partners/{partner}/approve', [PartnerController::class, 'approve'])->name('partners.approve');
    Route::post('/partners/{partner}/reject', [PartnerController::class, 'reject'])->name('partners.reject');
});

Route::middleware(['auth', 'customer'])->group(function () {
    Route::get('/beranda', [HomeController::class, 'index'])->name('beranda');

    Route::view('/status-pesanan', 'status-pesanan')->name('status-pesanan');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat');
    Route::view('/profil', 'profil', ['activeSection' => 'profile'])->name('profil');
    Route::get('/riwayat-pesanan', [OrderController::class, 'history'])->name('riwayat-pesanan');

    Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/pesanan/{order}/payment', [OrderController::class, 'pay'])->name('orders.pay');
    Route::put('/profil', function (Request $request) {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf A-Z tanpa angka atau simbol.',
        ]);

        $user->update($validated);

        return redirect()->route('profil')->with('success', 'Profil berhasil diperbarui.');
    })->name('profil.update');
});

Route::middleware(['auth', 'partner'])->group(function () {
    Route::prefix('mitra')->name('partner.')->group(function () {
        Route::get('/dashboard', [PartnerPortalController::class, 'dashboard'])->name('dashboard');
        Route::put('/dashboard', [PartnerPortalController::class, 'update'])->name('dashboard.update');
        Route::get('/chat', [ChatController::class, 'index'])->name('chat');
    });

    Route::get('/mitra/pesanan', [OrderController::class, 'merchantIndex'])->name('mitra.orders.index');
    Route::post('/pesanan/{order}/approve', [OrderController::class, 'approve'])->name('orders.approve');
    Route::post('/pesanan/{order}/reject', [OrderController::class, 'reject'])->name('orders.reject');
    Route::post('/pesanan/{order}/complete', [OrderController::class, 'complete'])->name('orders.complete');
});

Route::middleware('auth')->post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');
