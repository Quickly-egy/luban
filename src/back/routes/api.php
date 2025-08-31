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
use App\Http\Controllers\Api\FeatureController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\StatisticController;
use App\Http\Controllers\Api\HistoryFeatureController;
use App\Http\Controllers\Api\HeroSectionController;
use App\Http\Controllers\Api\LabelController;
use App\Http\Controllers\Api\TaxController;
use App\Http\Controllers\Api\StockSettingController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductReviewController;
use App\Http\Controllers\Api\WarehouseProductController;
use App\Http\Controllers\Api\StockTransferController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\WarehouseDamageController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\Api\ClientAddressController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\PackageReviewController;
use App\Http\Controllers\Api\YearlyOfferBannerController;
use App\Http\Controllers\Api\GeographyController;
use App\Http\Controllers\Api\OrderExternalController;
use App\Http\Controllers\Api\AdminAlertsController;
use App\Http\Controllers\Api\FreeShippingThresholdController;
use App\Http\Controllers\Api\ShippingPriceController;
use App\Http\Controllers\Api\OrderReportController;
use App\Http\Controllers\Api\CustomerAnalysisReportController;
use App\Http\Controllers\Api\SalesSummaryReportController;
use App\Http\Controllers\Api\AbandonedCartController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\ExternalBillController;
use App\Http\Controllers\Api\AccountOrderController;

/*
|--------------------------------------------------------------------------
| Public API Routes - جميع APIs عامة بدون authentication
|--------------------------------------------------------------------------
*/

// ===========================================
// 🔐 Authentication & Admin APIs
// ===========================================
// Account with Order Creation
Route::post('/account-with-order', [AccountOrderController::class, 'createAccountWithOrder']);
Route::post('/verify-otp-and-create-order', [AccountOrderController::class, 'verifyOtpAndCreateOrder']);

// Auth Routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::get('/me', [AuthController::class, 'me']);
Route::post('/change-password', [AuthController::class, 'changePassword']);
Route::post('/verify-2fa', [AuthController::class, 'verifyTwoFactorCode']);
Route::post('/admin/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/admin/reset-password', [AuthController::class, 'resetPassword']);

// Two Factor Authentication Routes
Route::post('/auth/enable-2fa', [AuthController::class, 'enableTwoFactor']);
Route::post('/auth/disable-2fa', [AuthController::class, 'disableTwoFactor']);
Route::post('/auth/enable-2fa-for-admin', [AuthController::class, 'enableTwoFactorForAdmin']);
Route::post('/auth/disable-2fa-for-admin', [AuthController::class, 'disableTwoFactorForAdmin']);

// Roles Routes
Route::apiResource('roles', RoleController::class);

// Permissions Routes
Route::apiResource('permissions', PermissionController::class);

// Admins Routes
Route::apiResource('admins', AdminController::class);
Route::patch('/admins/{admin}/toggle-status', [AdminController::class, 'toggleStatus']);
Route::post('/admins/{admin}/reset-password', [AdminController::class, 'resetPassword']);

// Login Logs Routes
Route::get('/login-logs', [LoginLogController::class, 'index']);
Route::get('/login-logs/{id}', [LoginLogController::class, 'show']);
Route::get('/admins/{admin}/login-logs', [LoginLogController::class, 'getAdminLogs']);

// Admin Activity Routes
Route::get('/admin-activities', [AdminActivityController::class, 'index']);
Route::get('/admins/{admin}/activities', [AdminActivityController::class, 'getAdminActivities']);

// ===========================================
// 🌍 Geography APIs
// ===========================================

Route::get('/countries', [GeographyController::class, 'getCountries']);
Route::get('/countries/{countryName}/cities', [GeographyController::class, 'getCities']);
Route::get('/detect-user-country', [GeographyController::class, 'detectUserCountry']);
Route::delete('/geography/cache', [GeographyController::class, 'clearCache']);

// ===========================================
// 📦 External Order APIs
// ===========================================

Route::post('/external-order', [OrderExternalController::class, 'submitOrder']);
Route::put('/external-order/update-shipping', [OrderExternalController::class, 'updateShippingData']);
Route::put('/external-order/update-order-data', [OrderExternalController::class, 'updateOrderData']);
Route::get('/external-order/test-connection', [OrderExternalController::class, 'testConnection']);
Route::get('/external-order/token-status', [OrderExternalController::class, 'getTokenStatus']);
Route::delete('/external-order/clear-token', [OrderExternalController::class, 'clearToken']);

// ===========================================
// 📚 Content Management APIs
// ===========================================

// FAQ Categories
Route::get('/faq-categories', [FaqCategoryController::class, 'index']);
Route::post('/faq-categories', [FaqCategoryController::class, 'store']);
Route::get('/faq-categories/{id}', [FaqCategoryController::class, 'show']);
Route::put('/faq-categories/{id}', [FaqCategoryController::class, 'update']);
Route::delete('/faq-categories/{id}', [FaqCategoryController::class, 'destroy']);
Route::patch('/faq-categories/{id}/toggle-status', [FaqCategoryController::class, 'toggleStatus']);

// FAQs
Route::get('/faqs', [FaqController::class, 'index']);
Route::post('/faqs', [FaqController::class, 'store']);
Route::get('/faqs/{id}', [FaqController::class, 'show']);
Route::put('/faqs/{id}', [FaqController::class, 'update']);
Route::delete('/faqs/{id}', [FaqController::class, 'destroy']);

// Contact Information
Route::get('/contact', [ContactInfoController::class, 'index']);
Route::post('/contact', [ContactInfoController::class, 'store']);
Route::put('/contact', [ContactInfoController::class, 'update']);

// Contact Forms
Route::get('/contact-forms', [ContactFormController::class, 'index']);
Route::post('/contact-forms', [ContactFormController::class, 'store']);
Route::delete('/contact-forms/{id}', [ContactFormController::class, 'destroy']);

// Content Pages
Route::get('/content-pages', [ContentPageController::class, 'index']);
Route::get('/content-pages/{id}', [ContentPageController::class, 'show']);
Route::get('/content-pages/slug/{slug}', [ContentPageController::class, 'getBySlug']);
Route::post('/content-pages', [ContentPageController::class, 'store']);
Route::put('/content-pages/{id}', [ContentPageController::class, 'update']);
Route::delete('/content-pages/{id}', [ContentPageController::class, 'destroy']);

// Home Sliders
Route::get('/home-sliders', [HomeSliderController::class, 'index']);
Route::post('/home-sliders', [HomeSliderController::class, 'store']);
Route::put('/home-sliders/{id}', [HomeSliderController::class, 'update']);
Route::delete('/home-sliders/{id}', [HomeSliderController::class, 'destroy']);
Route::post('/home-sliders/update-order', [HomeSliderController::class, 'updateOrder']);

// Testimonials
Route::get('/testimonials', [TestimonialController::class, 'index']);
Route::post('/testimonials', [TestimonialController::class, 'store']);
Route::put('/testimonials/{id}', [TestimonialController::class, 'update']);
Route::delete('/testimonials/{id}', [TestimonialController::class, 'destroy']);

// Newsletter
Route::get('/newsletter', [NewsletterController::class, 'index']);
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe']);
Route::delete('/newsletter/{newsletter}', [NewsletterController::class, 'destroy']);

// ===========================================
// 🏢 Warehouse Management APIs
// ===========================================

Route::apiResource('warehouses', WarehouseController::class);

// Warehouse Products
Route::prefix('warehouses/{warehouse_id}')->group(function () {
    Route::get('products', [WarehouseProductController::class, 'getWarehouseProducts']);
    Route::post('products', [WarehouseProductController::class, 'addProductToWarehouse']);
    Route::get('products/search', [WarehouseProductController::class, 'searchWarehouseProducts']);
    Route::get('products/{product_id}', [WarehouseProductController::class, 'getWarehouseProductDetails']);
    Route::put('products/{product_id}/quantity', [WarehouseProductController::class, 'updateProductQuantity']);
    Route::delete('products/{product_id}', [WarehouseProductController::class, 'removeProductFromWarehouse']);
});

// Warehouse Damages
Route::prefix('warehouse-damages')->group(function () {
    Route::get('/', [WarehouseDamageController::class, 'index']);
    Route::post('/', [WarehouseDamageController::class, 'store']);
    Route::get('/{id}', [WarehouseDamageController::class, 'show']);
    Route::put('/{id}', [WarehouseDamageController::class, 'update']);
    Route::delete('/{id}', [WarehouseDamageController::class, 'destroy']);
    Route::patch('/{id}/confirm', [WarehouseDamageController::class, 'confirm']);
    Route::patch('/{id}/reject', [WarehouseDamageController::class, 'reject']);
    Route::get('/statistics/all', [WarehouseDamageController::class, 'statistics']);
    Route::get('/warehouses/{warehouseId}/products', [WarehouseDamageController::class, 'getWarehouseProducts']);
});

// ===========================================
// 📦 Product Management APIs
// ===========================================

// Product Categories
Route::get('/product-categories', [ProductCategoryController::class, 'index']);
Route::get('/product-categories/with-products', [ProductCategoryController::class, 'getCategoriesWithProducts']);
Route::get('/product-categories/with-stock', [ProductCategoryController::class, 'getPublicCategoriesWithStock']);
Route::post('/product-categories', [ProductCategoryController::class, 'store']);
Route::get('/product-categories/{id}', [ProductCategoryController::class, 'show']);
Route::put('/product-categories/{id}', [ProductCategoryController::class, 'update']);
Route::post('/product-categories/{id}', [ProductCategoryController::class, 'update']); // For form-data with image
Route::delete('/product-categories/{id}', [ProductCategoryController::class, 'destroy']);

// Products
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/admin', [ProductController::class, 'getAdminProducts']);
Route::get('/products/with-reviews', [ProductController::class, 'getProductsWithReviews']);
Route::get('/products/{product}', [ProductController::class, 'show']);
Route::get('/products/category/{categoryId}', [ProductController::class, 'getByCategory']);
Route::get('/products/label/{labelId}', [ProductController::class, 'getByLabel']);
Route::post('/products', [ProductController::class, 'store']);
Route::put('/products/{product}', [ProductController::class, 'update']);
Route::post('/products/{product}/update-images', [ProductController::class, 'updateImages']);
Route::delete('/products/{product}', [ProductController::class, 'destroy']);
Route::patch('/products/{product}/toggle-availability', [ProductController::class, 'toggleAvailability']);
Route::post('/products/calculate-profit-margin', [ProductController::class, 'calculateProfitMargin']);

// Secondary Images Management
Route::get('/products/{product}/secondary-images', [ProductController::class, 'getSecondaryImages']);
Route::post('/products/{product}/secondary-images', [ProductController::class, 'addSecondaryImage']);
Route::delete('/products/{product}/secondary-images', [ProductController::class, 'removeSecondaryImage']);
Route::delete('/products/{product}/secondary-images/{image_index}', [ProductController::class, 'removeSecondaryImageByIndex']);

// Product Reviews
Route::get('/reviews', [ProductReviewController::class, 'getAllReviews']);
Route::get('/reviews/{id}', [ProductReviewController::class, 'getReview']);
Route::get('/reviews/product/{product_id}', [ProductReviewController::class, 'getProductReviews']);
Route::post('/reviews/add', [ProductReviewController::class, 'addReview']);
Route::post('/reviews/admin/add', [ProductReviewController::class, 'addAdminReview']);
Route::put('/reviews/{id}', [ProductReviewController::class, 'updateReview']);
Route::patch('/reviews/{id}/toggle-status', [ProductReviewController::class, 'toggleReviewStatus']);
Route::delete('/reviews/{id}', [ProductReviewController::class, 'deleteReview']);

// ===========================================
// 📰 News & Articles APIs
// ===========================================

// News Categories
Route::apiResource('news-categories', NewsCategoryController::class);

// Articles
Route::get('/articles', [ArticleController::class, 'index']);
Route::get('/articles/{id}', [ArticleController::class, 'show']);
Route::get('/articles/category/{categoryId}', [ArticleController::class, 'getByCategory']);
Route::post('/articles', [ArticleController::class, 'store']);
Route::put('/articles/{id}', [ArticleController::class, 'update']);
Route::post('/articles/{id}', [ArticleController::class, 'update']); // For form-data with images
Route::delete('/articles/{id}', [ArticleController::class, 'destroy']);

// ===========================================
// ⭐ Features & Statistics APIs
// ===========================================

// Features
Route::get('/features', [FeatureController::class, 'index']);
Route::post('/features', [FeatureController::class, 'store']);
Route::get('/features/{feature}', [FeatureController::class, 'show']);
Route::put('/features/{feature}', [FeatureController::class, 'update']);
Route::delete('/features/{feature}', [FeatureController::class, 'destroy']);
Route::post('/features/update-order', [FeatureController::class, 'updateOrder']);

// Statistics
Route::get('/statistics', [StatisticController::class, 'index']);
Route::post('/statistics', [StatisticController::class, 'store']);
Route::get('/statistics/{statistic}', [StatisticController::class, 'show']);
Route::put('/statistics/{statistic}', [StatisticController::class, 'update']);
Route::delete('/statistics/{statistic}', [StatisticController::class, 'destroy']);
Route::post('/statistics/update-order', [StatisticController::class, 'updateOrder']);

// History Features
Route::get('/history-features', [HistoryFeatureController::class, 'index']);
Route::post('/history-features', [HistoryFeatureController::class, 'store']);
Route::get('/history-features/{historyFeature}', [HistoryFeatureController::class, 'show']);
Route::put('/history-features/{historyFeature}', [HistoryFeatureController::class, 'update']);
Route::delete('/history-features/{historyFeature}', [HistoryFeatureController::class, 'destroy']);
Route::post('/history-features/update-order', [HistoryFeatureController::class, 'updateOrder']);

// Hero Section
Route::get('/hero-section', [HeroSectionController::class, 'index']);
Route::post('/hero-section', [HeroSectionController::class, 'store']);
Route::get('/hero-section/{heroSection}', [HeroSectionController::class, 'show']);
Route::put('/hero-section/{heroSection}', [HeroSectionController::class, 'update']);
Route::delete('/hero-section/{heroSection}', [HeroSectionController::class, 'destroy']);

// ===========================================
// 👥 Client Management APIs
// ===========================================

// Client Registration & Auth
Route::post('/clients/register', [ClientController::class, 'register']);
Route::post('/clients/verify-registration', [ClientController::class, 'verifyRegistration']);
Route::post('/clients/resend-verification', [ClientController::class, 'resendVerificationCode']);
Route::post('/clients/login', [ClientController::class, 'login']);
Route::post('/clients/login-with-2fa', [ClientController::class, 'loginWithTwoFactor']);
Route::post('/clients/verify-2fa', [ClientController::class, 'verifyTwoFactorCode']);
Route::post('/clients/forgot-password', [ClientController::class, 'forgotPassword']);
Route::post('/clients/reset-password', [ClientController::class, 'resetPassword']);
Route::post('/clients/forgot-password-whatsapp', [ClientController::class, 'forgotPasswordWhatsApp']);

// Client Profile & Management
Route::get('/clients', [ClientController::class, 'index']);
Route::get('/clients/{id}', [ClientController::class, 'show']);
Route::get('/clients/profile', [ClientController::class, 'getProfile']);
Route::post('/clients/profile', [ClientController::class, 'updateProfile']);
Route::put('/clients/{id}', [ClientController::class, 'update']);
Route::delete('/clients/{id}', [ClientController::class, 'destroy']);
Route::patch('/clients/{id}/toggle-status', [ClientController::class, 'toggleStatus']);
Route::post('/clients/logout', [ClientController::class, 'logout']);

// Client Phone Management
Route::post('/clients/request-phone-change', [ClientController::class, 'requestPhoneChange']);
Route::post('/clients/confirm-phone-change', [ClientController::class, 'confirmPhoneChange']);

// Client 2FA
Route::post('/clients/enable-2fa', [ClientController::class, 'enableTwoFactor']);
Route::post('/clients/disable-2fa', [ClientController::class, 'disableTwoFactor']);

// Admin Client 2FA Management
Route::post('/admin/clients/enable-2fa', [ClientController::class, 'adminEnableClientTwoFactor']);
Route::post('/admin/clients/disable-2fa', [ClientController::class, 'adminDisableClientTwoFactor']);
Route::get('/admin/clients/2fa-status', [ClientController::class, 'getClientsWithTwoFactorStatus']);
Route::post('/admin/clients/change-password', [ClientController::class, 'adminChangeClientPassword']);

// Admin Client Address Management (public for admin access)
Route::put('/admin/client-addresses/{id}', [ClientAddressController::class, 'adminUpdateAddress']);

// ===========================================
// 🏷️ Labels, Taxes & Settings APIs
// ===========================================

// Labels
Route::get('/labels', [LabelController::class, 'index']);
Route::post('/labels', [LabelController::class, 'store']);
Route::get('/labels/{label}', [LabelController::class, 'show']);
Route::put('/labels/{label}', [LabelController::class, 'update']);
Route::delete('/labels/{label}', [LabelController::class, 'destroy']);
Route::patch('/labels/{label}/toggle-status', [LabelController::class, 'toggleStatus']);

// Taxes
Route::get('/taxes', [TaxController::class, 'index']);
Route::post('/taxes', [TaxController::class, 'store']);
Route::get('/taxes/{tax}', [TaxController::class, 'show']);
Route::put('/taxes/{tax}', [TaxController::class, 'update']);
Route::delete('/taxes/{tax}', [TaxController::class, 'destroy']);
Route::patch('/taxes/{tax}/toggle-status', [TaxController::class, 'toggleStatus']);

// Stock Settings
Route::get('/stock-settings', [StockSettingController::class, 'index']);
Route::get('/stock-settings/threshold', [StockSettingController::class, 'getThreshold']);
Route::post('/stock-settings', [StockSettingController::class, 'store']);
Route::post('/stock-settings/threshold', [StockSettingController::class, 'updateThreshold']);
Route::patch('/stock-settings/toggle-status', [StockSettingController::class, 'toggleStatus']);

// ===========================================
// 📊 Stock Transfer APIs
// ===========================================

Route::get('/stock-transfers', [StockTransferController::class, 'index']);
Route::get('/stock-transfers/{id}', [StockTransferController::class, 'show']);
Route::get('/products/{productId}/transfer-history', [StockTransferController::class, 'getProductTransferHistory']);
Route::get('/warehouses/{warehouseId}/available-products', [StockTransferController::class, 'getAvailableProducts']);
Route::post('/stock-transfers', [StockTransferController::class, 'store']);
Route::post('/stock-transfers/quick-transfer', [StockTransferController::class, 'quickTransfer']);
Route::post('/stock-transfers/{id}/execute', [StockTransferController::class, 'execute']);
Route::post('/stock-transfers/{id}/cancel', [StockTransferController::class, 'cancel']);

// ===========================================
// 🛒 Orders APIs
// ===========================================

Route::prefix('orders')->group(function () {
    Route::get('/report', [\App\Http\Controllers\Api\OrderReportController::class, 'report']);
    Route::get('/', [OrderController::class, 'index']);
    Route::post('/', [OrderController::class, 'store']);
    Route::post('/track', [OrderController::class, 'trackOrder']);
    Route::get('/client/{client_id}', [OrderController::class, 'getClientOrders']);
    Route::get('/{id}', [OrderController::class, 'show']);
    Route::get('/{order}/awb', [OrderController::class, 'downloadAwb']);
    Route::patch('/{id}/status', [OrderController::class, 'updateStatus']);
    Route::post('/tabby/update-status', [OrderController::class, 'updateTabbyPaymentStatus']);
    Route::patch('/{id}/internal-status', [OrderController::class, 'updateInternalStatus']);
    Route::delete('/{id}', [OrderController::class, 'destroy']);

    // Admin Notes Routes for Orders
    Route::get('/{order}/admin-notes', [\App\Http\Controllers\Api\OrderAdminNoteController::class, 'index']);
    Route::post('/{order}/admin-notes', [\App\Http\Controllers\Api\OrderAdminNoteController::class, 'store']);
    Route::get('/{order}/admin-notes/options', [\App\Http\Controllers\Api\OrderAdminNoteController::class, 'getOptions']);
    Route::get('/{order}/admin-notes/statistics', [\App\Http\Controllers\Api\OrderAdminNoteController::class, 'statistics']);
    Route::get('/{order}/admin-notes/{note}', [\App\Http\Controllers\Api\OrderAdminNoteController::class, 'show']);
    Route::put('/{order}/admin-notes/{note}', [\App\Http\Controllers\Api\OrderAdminNoteController::class, 'update']);
    Route::delete('/{order}/admin-notes/{note}', [\App\Http\Controllers\Api\OrderAdminNoteController::class, 'destroy']);
});

// ===========================================
// 💰 Discounts & Coupons APIs
// ===========================================

// Discounts
Route::prefix('discounts')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\DiscountController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\DiscountController::class, 'store']);
    Route::post('/flexible', [\App\Http\Controllers\Api\DiscountController::class, 'createFlexible']);
    Route::get('/flexible', [\App\Http\Controllers\Api\DiscountController::class, 'index']);
    Route::get('/item-discounts', [\App\Http\Controllers\Api\DiscountController::class, 'getItemDiscounts']);
    Route::get('/{discount}', [\App\Http\Controllers\Api\DiscountController::class, 'show']);
    Route::put('/{discount}', [\App\Http\Controllers\Api\DiscountController::class, 'update']);
    Route::delete('/{discount}', [\App\Http\Controllers\Api\DiscountController::class, 'destroy']);
    Route::patch('/{discount}/activate', [\App\Http\Controllers\Api\DiscountController::class, 'activate']);
    Route::patch('/{discount}/deactivate', [\App\Http\Controllers\Api\DiscountController::class, 'deactivate']);
    Route::patch('/{discount}/extend-expiration', [\App\Http\Controllers\Api\DiscountController::class, 'extendExpiration']);
    Route::get('/{discount}/statistics', [\App\Http\Controllers\Api\DiscountController::class, 'statistics']);
    Route::post('/{discount}/preview', [\App\Http\Controllers\Api\DiscountController::class, 'preview']);
    Route::post('/{discount}/apply-to-item', [\App\Http\Controllers\Api\DiscountController::class, 'applyToItem']);
});

// Product Discounts
Route::get('/products/{product}/discounts', [\App\Http\Controllers\Api\DiscountController::class, 'getProductDiscounts']);

// Coupons
Route::prefix('coupons')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\CouponController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\CouponController::class, 'store']);
    Route::get('/valid', [\App\Http\Controllers\Api\CouponController::class, 'getValidCoupons']);
    Route::post('/validate', [\App\Http\Controllers\Api\CouponController::class, 'validateCoupon']);
    Route::post('/find-by-code', [\App\Http\Controllers\Api\CouponController::class, 'findByCode']);
    Route::get('/{coupon}', [\App\Http\Controllers\Api\CouponController::class, 'show']);
    Route::put('/{coupon}', [\App\Http\Controllers\Api\CouponController::class, 'update']);
    Route::delete('/{coupon}', [\App\Http\Controllers\Api\CouponController::class, 'destroy']);
    Route::patch('/{coupon}/activate', [\App\Http\Controllers\Api\CouponController::class, 'activate']);
    Route::patch('/{coupon}/deactivate', [\App\Http\Controllers\Api\CouponController::class, 'deactivate']);
    Route::patch('/{coupon}/extend-expiration', [\App\Http\Controllers\Api\CouponController::class, 'extendExpiration']);
    Route::patch('/{coupon}/increase-usage-limit', [\App\Http\Controllers\Api\CouponController::class, 'increaseUsageLimit']);
    Route::post('/{coupon}/regenerate-code', [\App\Http\Controllers\Api\CouponController::class, 'regenerateCode']);
    Route::get('/{coupon}/statistics', [\App\Http\Controllers\Api\CouponController::class, 'statistics']);
});

// ===========================================
// 💝 Wishlist & Cart APIs
// ===========================================

// Wishlist
Route::prefix('wishlist')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\WishlistController::class, 'index']);
    Route::post('/add', [\App\Http\Controllers\Api\WishlistController::class, 'add']);
    Route::delete('/remove', [\App\Http\Controllers\Api\WishlistController::class, 'remove']);
    Route::post('/check', [\App\Http\Controllers\Api\WishlistController::class, 'check']);
    Route::get('/count', [\App\Http\Controllers\Api\WishlistController::class, 'count']);
});

// Cart
Route::prefix('cart')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\CartController::class, 'index']);
    Route::post('/add', [\App\Http\Controllers\Api\CartController::class, 'add']);
    Route::put('/update', [\App\Http\Controllers\Api\CartController::class, 'updateQuantity']);
    Route::delete('/remove', [\App\Http\Controllers\Api\CartController::class, 'remove']);
    Route::delete('/clear', [\App\Http\Controllers\Api\CartController::class, 'clear']);
    Route::get('/summary', [\App\Http\Controllers\Api\CartController::class, 'summary']);
});

// Abandoned Cart APIs
Route::prefix('abandoned-carts')->group(function () {
    Route::post('/save', [\App\Http\Controllers\Api\AbandonedCartController::class, 'saveAbandonedCart']);
    Route::get('/list', [\App\Http\Controllers\Api\AbandonedCartController::class, 'getAbandonedCarts']);
    Route::get('/statistics', [\App\Http\Controllers\Api\AbandonedCartController::class, 'getAbandonedCartsStatistics']);
    Route::delete('/{id}', [\App\Http\Controllers\Api\AbandonedCartController::class, 'deleteAbandonedCart']);
});

// Wallet Management APIs
Route::prefix('wallets')->group(function () {
    Route::get('/', [WalletController::class, 'index']);
    Route::post('/', [WalletController::class, 'store']);
    Route::get('/{id}', [WalletController::class, 'show']);
    Route::put('/{id}', [WalletController::class, 'update']);
    Route::delete('/{id}', [WalletController::class, 'destroy']);
    Route::post('/{id}/add-balance', [WalletController::class, 'addBalance']);
    Route::post('/{id}/deduct-balance', [WalletController::class, 'deductBalance']);
    Route::get('/{id}/transactions', [WalletController::class, 'transactions']);
    Route::post('/transfer', [WalletController::class, 'transfer']);
    Route::post('/create-defaults', [WalletController::class, 'createDefaultWallets']);
    Route::get('/statistics/overview', [WalletController::class, 'statistics']);
});

// External Bills APIs
Route::prefix('external-bills')->group(function () {
    Route::get('/', [ExternalBillController::class, 'index']);
    Route::post('/', [ExternalBillController::class, 'store']);
    Route::post('/from-order', [ExternalBillController::class, 'createFromOrder']);
    Route::get('/{id}', [ExternalBillController::class, 'show']);
    Route::post('/{id}/mark-paid', [ExternalBillController::class, 'markAsPaid']);
    Route::post('/{id}/cancel', [ExternalBillController::class, 'cancel']);
    Route::post('/{id}/refund', [ExternalBillController::class, 'refund']);
    Route::get('/statistics/overview', [ExternalBillController::class, 'statistics']);
});

// ===========================================
// 💱 Currency APIs
// ===========================================

Route::prefix('currencies')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\CurrencyController::class, 'index']);
    Route::get('/active', [\App\Http\Controllers\Api\CurrencyController::class, 'active']);
    Route::post('/convert', [\App\Http\Controllers\Api\CurrencyController::class, 'convert']);
    Route::post('/', [\App\Http\Controllers\Api\CurrencyController::class, 'store']);
    Route::put('/{currency}', [\App\Http\Controllers\Api\CurrencyController::class, 'update']);
    Route::delete('/{currency}', [\App\Http\Controllers\Api\CurrencyController::class, 'destroy']);
    Route::post('/{currency}/set-default', [\App\Http\Controllers\Api\CurrencyController::class, 'setDefault']);
    Route::post('/{currency}/toggle-status', [\App\Http\Controllers\Api\CurrencyController::class, 'toggleStatus']);
});

// ===========================================
// 🎫 Tickets APIs
// ===========================================

Route::prefix('tickets')->name('tickets.')->group(function () {
    Route::get('/', [TicketController::class, 'index'])->name('index');
    Route::post('/', [TicketController::class, 'store'])->name('store');
    Route::get('/{id}', [TicketController::class, 'show'])->name('show');
    Route::post('/{id}/messages', [TicketController::class, 'addMessage'])->name('add-message');
    Route::delete('/{ticketId}/messages/{messageId}', [TicketController::class, 'deleteMessage'])->name('delete-message');
    Route::patch('/{id}/status', [TicketController::class, 'updateStatus'])->name('update-status');
    Route::get('/messages/{messageId}/attachments/{fileName}', [TicketController::class, 'downloadAttachment'])->name('download-attachment');
    Route::get('/statistics/overview', [TicketController::class, 'statistics'])->name('statistics');
    Route::get('/admin/clients', [TicketController::class, 'getClients'])->name('clients');
    Route::get('/admin/admins', [TicketController::class, 'getAdmins'])->name('admins');
});

// ===========================================
// 📦 Packages APIs
// ===========================================

Route::prefix('packages')->group(function () {
    Route::get('/', [PackageController::class, 'index']);
    Route::post('/', [PackageController::class, 'store']);
    Route::get('/{id}', [PackageController::class, 'show']);
    Route::put('/{id}', [PackageController::class, 'update']);
    Route::delete('/{id}', [PackageController::class, 'destroy']);
    Route::patch('/{id}/toggle-status', [PackageController::class, 'toggleStatus']);
        Route::post('/{id}/update-main-image', [PackageController::class, 'updateMainImage']);
    Route::post('/{id}/add-secondary-images', [PackageController::class, 'addSecondaryImages']);
    Route::delete('/{id}/remove-secondary-images', [PackageController::class, 'removeSecondaryImages']);
    Route::post('/{id}/replace-secondary-images', [PackageController::class, 'replaceSecondaryImages']);
    Route::get('/{id}/images', [PackageController::class, 'getPackageImages']);
    Route::delete('/{id}/secondary-images/{imageIndex}', [PackageController::class, 'removeSecondaryImageByIndex']);
    Route::delete('/{id}/secondary-image', [PackageController::class, 'removeSecondaryImageByPath']);

});

// Package Reviews
Route::post('/packages/{package}/reviews', [PackageReviewController::class, 'store']);
Route::put('/packages/{package}/reviews/{review}', [PackageReviewController::class, 'update']);
Route::delete('/packages/{package}/reviews/{review}', [PackageReviewController::class, 'destroy']);

// ===========================================
// 🎉 Yearly Offer Banner APIs
// ===========================================

Route::get('/yearly-offer-banners', [YearlyOfferBannerController::class, 'index']);
Route::post('/yearly-offer-banners', [YearlyOfferBannerController::class, 'store']);
Route::post('/yearly-offer-banners/{banner}', [YearlyOfferBannerController::class, 'update']);
Route::delete('/yearly-offer-banners/{banner}', [YearlyOfferBannerController::class, 'destroy']);

// ===========================================
// 🚨 Admin Alerts APIs
// ===========================================

Route::prefix('admin/alerts')->group(function () {
    Route::get('/', [AdminAlertsController::class, 'getAllAlerts']);
    Route::get('/summary', [AdminAlertsController::class, 'getAlertsSummary']);
    Route::get('/tickets', [AdminAlertsController::class, 'getUnansweredTicketsAlert']);
    Route::get('/stock', [AdminAlertsController::class, 'getLowStockAlert']);
    Route::get('/orders', [AdminAlertsController::class, 'getDelayedOrdersAlert']);
});

// ===========================================
// 🔐 Protected Client Routes (Require Authentication)
// ===========================================

Route::middleware(['auth:sanctum'])->group(function () {
    // Client Addresses - محمي بـ authentication token
    Route::prefix('client/addresses')->group(function () {
        Route::get('/', [ClientAddressController::class, 'index']);
        Route::post('/', [ClientAddressController::class, 'store']);
        Route::put('/{id}', [ClientAddressController::class, 'update']);
        Route::delete('/{id}', [ClientAddressController::class, 'destroy']);
    });

    // 🎫 Client Tickets - محمي بـ authentication token
    Route::prefix('client/tickets')->name('client.tickets.')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index');
        Route::post('/', [TicketController::class, 'store'])->name('store');
        Route::get('/{id}', [TicketController::class, 'show'])->name('show');
        Route::post('/{id}/messages', [TicketController::class, 'addMessage'])->name('add-message');
        Route::get('/messages/{messageId}/attachments/{fileName}', [TicketController::class, 'downloadAttachment'])->name('download-attachment');
    });

    // 🔐 Client Account Management - محمي بـ authentication token
    Route::post('/clients/change-password', [ClientController::class, 'changePassword']);

    // 🛒 Client Orders - محمي بـ authentication token
    Route::prefix('my-orders')->group(function () {
        Route::get('/', [OrderController::class, 'getMyOrders']);
        Route::get('/{orderId}', [OrderController::class, 'getMyOrder']);
        Route::patch('/{orderId}/cancel', [OrderController::class, 'cancelMyOrder']);
    });
});

// ===========================================
// 🧪 Test Routes
// ===========================================

Route::middleware('test.token')->group(function () {
    Route::get('/test', function () {
        return response()->json(['message' => 'Test API is working!']);
    });
}); 

// Free Shipping Threshold APIs (بدون توكين)
Route::get('/free-shipping-thresholds', [\App\Http\Controllers\Api\FreeShippingThresholdController::class, 'index']);
Route::put('/free-shipping-thresholds/{country_code}', [\App\Http\Controllers\Api\FreeShippingThresholdController::class, 'update']); 

// Shipping Price APIs (بدون توكين)
Route::get('/shipping-prices', [\App\Http\Controllers\Api\ShippingPriceController::class, 'index']);
Route::put('/shipping-prices/{country_code}', [\App\Http\Controllers\Api\ShippingPriceController::class, 'update']); 

// Current server time API
Route::get('/server-time', function () {
    return response()->json([
        'success' => true,
        'server_time' => now()->toDateTimeString(),
        'timestamp' => now()->timestamp,
    ]);
}); 

Route::get('/orders/report', [\App\Http\Controllers\Api\OrderReportController::class, 'report']);   
Route::get('/customers/{client_id}/analysis-report', [\App\Http\Controllers\Api\CustomerAnalysisReportController::class, 'report']); 
Route::get('/customers/analysis-report/all', [\App\Http\Controllers\Api\CustomerAnalysisReportController::class, 'reportAll']); 
// تقرير الملخص المالي (بدون توكين)
Route::get('/sales-summary-report', [\App\Http\Controllers\Api\SalesSummaryReportController::class, 'summary']); 