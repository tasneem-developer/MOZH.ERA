
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CustomBouquetController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\AuthController;

use App\Http\Controllers\Admin\WrappingTypeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\WrappingColorController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ColorController;

// Home
Route::get('/', [HomeController::class, 'index'])->name('home');

// Products
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

// Contact
Route::get('/contact', [ContactController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.store');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])
        ->name('password.request');

    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:3,1')
        ->name('password.email');

    Route::get('/reset-password', [AuthController::class, 'showResetPassword'])
        ->name('password.reset');

    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/email/verify', [AuthController::class, 'verificationNotice'])
    ->name('verification.notice');

Route::post('/email/verify-code', [AuthController::class, 'verifyEmailCode'])
    ->middleware('throttle:6,1')
    ->name('verification.code');

Route::post('/email/resend-code', [AuthController::class, 'resendVerificationCode'])
    ->middleware('throttle:3,1')
    ->name('verification.resend');
// Verified customer
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile.edit');
    Route::patch('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AuthController::class, 'updatePassword'])->name('password.change');

    // Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    // Custom Bouquet
    Route::get('/custom-bouquet', [CustomBouquetController::class, 'create'])
        ->name('custom-bouquet.create');

    Route::post('/custom-bouquet', [CustomBouquetController::class, 'store'])
        ->name('custom-bouquet.store');

    // Checkout
    Route::get('/checkout', [CheckoutController::class, 'index'])
        ->name('checkout.index');

    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->name('checkout.store');

    // Customer Orders
    Route::get('/orders', [OrderController::class, 'index'])
        ->name('orders.index');

    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->name('orders.show');
});

// Admin
Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // Products
        Route::resource('products', AdminProductController::class);

        Route::patch('/products/{product}/toggle-status',
            [AdminProductController::class, 'toggleStatus']
        )->name('products.toggle-status');

        // Categories
        Route::resource('categories', AdminCategoryController::class);

        Route::patch('/categories/{category}/toggle-status',
            [AdminCategoryController::class, 'toggleStatus']
        )->name('categories.toggle-status');

        // Wrapping
        Route::get('/wrapping', [WrappingTypeController::class, 'index'])
            ->name('wrapping.index');

        Route::get('/wrapping/create', [WrappingTypeController::class, 'create'])
            ->name('wrapping.create');

        Route::post('/wrapping', [WrappingTypeController::class, 'store'])
            ->name('wrapping.store');

        Route::get('/wrapping/{wrappingType}/edit', [WrappingTypeController::class, 'edit'])
            ->name('wrapping.edit');

        Route::put('/wrapping/{wrappingType}', [WrappingTypeController::class, 'update'])
            ->name('wrapping.update');

        Route::delete('/wrapping/{wrappingType}', [WrappingTypeController::class, 'destroy'])
            ->name('wrapping.destroy');

        Route::patch('/wrapping/{wrappingType}/activate',
            [WrappingTypeController::class, 'activate']
        )->name('wrapping.activate');

        // Orders
        Route::resource('orders', AdminOrderController::class)
            ->only(['index', 'show', 'update']);

        // Colors
        Route::get('/colors', [ColorController::class, 'index'])
            ->name('colors.index');

        Route::post('/colors', [ColorController::class, 'store'])
            ->name('colors.store');

        Route::put('/colors/{color}', [ColorController::class, 'update'])
            ->name('colors.update');

        Route::patch('/colors/{color}/toggle-status',
            [ColorController::class, 'toggleStatus']
        )->name('colors.toggle-status');
    });
