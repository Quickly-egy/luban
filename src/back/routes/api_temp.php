<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LoginLogController;
use App\Http\Controllers\Api\AdminActivityController;
use App\Http\Controllers\Api\FaqCategoryController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\ContactInfoController;
use App\Http\Controllers\Api\ContactFormController;
use App\Http\Controllers\Api\ContentPageController;
use App\Http\Controllers\Api\HomeSliderController;
use App\Http\Controllers\Api\TestimonialController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\NewsCategoryController;
use App\Http\Controllers\ArticleController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Public routes - no authentication required
Route::post('/login', [AuthController::class, 'login']);

// Public Content Pages Routes (no authentication required)
Route::get('/content-pages/{id}', [ContentPageController::class, 'show']);

// Public FAQ Categories Routes (no authentication required)
Route::get('/faq-categories', [FaqCategoryController::class, 'index']);

// Public FAQ Routes (no authentication required)
Route::get('/faqs', [FaqController::class, 'index']);

// Public Contact Information Routes (no authentication required)
Route::get('/contact', [ContactInfoController::class, 'index']);

// Public Contact Form Routes (no authentication required)
Route::post('/contact-forms', [ContactFormController::class, 'store']);

// Public Home Slider Routes (no authentication required)
Route::get('/home-sliders', [HomeSliderController::class, 'index']);

// Public Testimonials Routes (no authentication required)
Route::get('/testimonials', [TestimonialController::class, 'index']);

// Public Product Categories Routes (no authentication required)
Route::get('/product-categories', [ProductCategoryController::class, 'index']);

// Public News Categories Routes (no authentication required)
Route::get('/news-categories', [NewsCategoryController::class, 'index']);

// Newsletter Routes
Route::post('newsletter/subscribe', [NewsletterController::class, 'subscribe']);
Route::get('newsletter', [NewsletterController::class, 'index']);
Route::delete('newsletter/{newsletter}', [NewsletterController::class, 'destroy']);

// Protected routes - require authentication
Route::middleware(['auth:sanctum'])->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // Roles routes
    Route::apiResource('roles', RoleController::class);

    // Permissions routes
    Route::apiResource('permissions', PermissionController::class);

    // Admins routes
    Route::apiResource('admins', AdminController::class);

    // Admin routes
    Route::patch('/admins/{admin}/toggle-status', [AdminController::class, 'toggleStatus']);
    Route::post('/admins/{admin}/reset-password', [AdminController::class, 'resetPassword']);

    // Login Logs routes
    Route::get('/login-logs', [LoginLogController::class, 'index']);
    Route::get('/login-logs/{id}', [LoginLogController::class, 'show']);
    Route::get('/admins/{admin}/login-logs', [LoginLogController::class, 'getAdminLogs']);

    // Admin Activity routes
    Route::get('/admin-activities', [AdminActivityController::class, 'index']);
    Route::get('/admins/{admin}/activities', [AdminActivityController::class, 'getAdminActivities']);

    // FAQ Categories Routes
    Route::patch('/faq-categories/{id}/toggle-status', [FaqCategoryController::class, 'toggleStatus']);
    Route::post('/faq-categories', [FaqCategoryController::class, 'store']);
    Route::get('/faq-categories/{id}', [FaqCategoryController::class, 'show']);
    Route::put('/faq-categories/{id}', [FaqCategoryController::class, 'update']);
    Route::delete('/faq-categories/{id}', [FaqCategoryController::class, 'destroy']);

    // FAQ Routes
    Route::post('/faqs', [FaqController::class, 'store']);
    Route::get('/faqs/{id}', [FaqController::class, 'show']);
    Route::put('/faqs/{id}', [FaqController::class, 'update']);
    Route::delete('/faqs/{id}', [FaqController::class, 'destroy']);

    // Contact Information Routes
    Route::post('/contact', [ContactInfoController::class, 'store']);
    Route::put('/contact', [ContactInfoController::class, 'update']);

    // Contact Form Routes
    Route::get('/contact-forms', [ContactFormController::class, 'index']);
    Route::delete('/contact-forms/{id}', [ContactFormController::class, 'destroy']);

    // Protected Content Pages Routes (require authentication)
    Route::prefix('content-pages')->group(function () {
        Route::get('/', [ContentPageController::class, 'index']);
        Route::get('/slug/{slug}', [ContentPageController::class, 'getBySlug']);
        Route::post('/', [ContentPageController::class, 'store']);
        Route::put('/{id}', [ContentPageController::class, 'update']);
        Route::delete('/{id}', [ContentPageController::class, 'destroy']);
    });

    // Protected Home Slider Routes (require authentication)
    Route::prefix('home-sliders')->group(function () {
        Route::post('/', [HomeSliderController::class, 'store']);
        Route::put('/{id}', [HomeSliderController::class, 'update']);
        Route::delete('/{id}', [HomeSliderController::class, 'destroy']);
        Route::post('/update-order', [HomeSliderController::class, 'updateOrder']);
    });

    // Protected Testimonials Routes (require authentication)
    Route::prefix('testimonials')->group(function () {
        Route::post('/', [TestimonialController::class, 'store']);
        Route::put('/{id}', [TestimonialController::class, 'update']);
        Route::delete('/{id}', [TestimonialController::class, 'destroy']);
    });

    // Warehouses Routes (require authentication)
    Route::apiResource('warehouses', WarehouseController::class);

    // Product Categories Routes (require authentication)
    Route::prefix('product-categories')->group(function () {
        Route::post('/', [ProductCategoryController::class, 'store']);
        Route::get('/{id}', [ProductCategoryController::class, 'show']);
        Route::put('/{id}', [ProductCategoryController::class, 'update']);
        Route::post('/{id}', [ProductCategoryController::class, 'update']); // For form-data with image
        Route::delete('/{id}', [ProductCategoryController::class, 'destroy']);
    });

    // News Categories Routes (require authentication)
    Route::apiResource('news-categories', NewsCategoryController::class)->except(['index']);
});

// Test API routes with fixed token
Route::middleware('test.token')->group(function () {
    // Add your test API routes here
    Route::get('/test', function () {
        return response()->json(['message' => 'Test API is working!']);
    });
});
// Public Articles Routes (no authentication required)
Route::get('/articles', [ArticleController::class, 'index']);
Route::get('/articles/{id}', [ArticleController::class, 'show']);
Route::get('/articles/category/{categoryId}', [ArticleController::class, 'getByCategory']);
