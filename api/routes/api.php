<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\BranchController as AdminBranchController;
use App\Http\Controllers\Admin\CatalogController as AdminCatalogController;
use App\Http\Controllers\Admin\CrmController as AdminCrmController;
use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\InventoryController as AdminInventoryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PosController as AdminPosController;
use App\Http\Controllers\Admin\PromotionController as AdminPromotionController;
use App\Http\Controllers\Admin\SetingSystemController as AdminSetingSystemController;
use App\Http\Controllers\Admin\UserAndRoleController as AdminUserAndRoleController;
use App\Http\Controllers\Cms\BannerController as CmsBannerController;
use App\Http\Controllers\Cms\CommentController as CmsCommentController;
use App\Http\Controllers\Cms\ContentPageController as CmsContentPageController;
use App\Http\Controllers\Cms\PostCategoryController as CmsPostCategoryController;
use App\Http\Controllers\Cms\PostController as CmsPostController;
use App\Http\Controllers\Cms\PublicContentController;
use App\Http\Controllers\Customer\AuthController as CustomerAuthController;
use App\Http\Controllers\Customer\CartController as CustomerCartController;
use App\Http\Controllers\Customer\CatalogController as CustomerCatalogController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\ProfileAndAddressController as CustomerProfileController;
use App\Http\Middleware\ApiSession;
use App\Http\Middleware\StaffAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/images/{name}', [ImageController::class, 'show'])
        ->where('name', '[a-f0-9]{64}\.(jpg|jpeg|png|webp|gif)')->name('images.show');

    Route::get('/health', fn () => response()->json([
        'data' => [
            'status' => 'ok',
            'timestamp_utc' => now()->utc()->toIso8601String(),
        ],
    ]))->name('api.v1.health');

    /*
    |--------------------------------------------------------------------------
    | 1. Public Storefront & CMS Public Endpoints
    |--------------------------------------------------------------------------
    */
    Route::get('/home', [PublicContentController::class, 'home'])->name('cms.public.home');
    Route::get('/post-categories', [PublicContentController::class, 'categories'])->name('cms.public.categories');
    Route::get('/posts', [PublicContentController::class, 'posts'])->name('cms.public.posts');
    Route::get('/posts/{slug}', [PublicContentController::class, 'postBySlug'])->name('cms.public.posts.show');
    Route::get('/pages/{slug}', [PublicContentController::class, 'pageBySlug'])->name('cms.public.pages.show');

    Route::get('/branches', [CustomerCatalogController::class, 'branches'])->name('customer.branches.index');
    Route::get('/categories', [CustomerCatalogController::class, 'categories'])->name('customer.categories.index');
    Route::get('/branches/{branchId}/skus', [CustomerCatalogController::class, 'branchSkus'])->name('customer.branches.skus');
    Route::get('/branches/{branchId}/skus/{skuId}', [CustomerCatalogController::class, 'branchSkuDetail'])->name('customer.branches.skus.show');

    /*
    |--------------------------------------------------------------------------
    | 2. Customer Auth & Authenticated Customer Endpoints
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('web')->name('customer.auth.register');
        Route::post('/web/login', [CustomerAuthController::class, 'login'])->middleware('web')->name('customer.auth.web_login');
        Route::post('/mobile/login', [CustomerAuthController::class, 'login'])->name('customer.auth.mobile_login');
        Route::post('/mobile/refresh', [CustomerAuthController::class, 'refresh'])->name('customer.auth.mobile_refresh');
    });

    Route::middleware(ApiSession::class)->group(function (): void {
        Route::get('/me', [CustomerAuthController::class, 'me'])->name('customer.me');
        Route::post('/auth/logout', [CustomerAuthController::class, 'logout'])->name('customer.auth.logout');
        Route::get('/auth/sessions', [CustomerAuthController::class, 'sessions'])->name('customer.auth.sessions');
        Route::delete('/auth/sessions/{id}', [CustomerAuthController::class, 'revokeSession'])->name('customer.auth.sessions.revoke');

        // Customer Profile, Addresses & Notifications
        Route::get('/me/profile', [CustomerProfileController::class, 'showProfile'])->name('customer.profile.show');
        Route::patch('/me/profile', [CustomerProfileController::class, 'updateProfile'])->name('customer.profile.update');
        Route::get('/me/addresses', [CustomerProfileController::class, 'listAddresses'])->name('customer.addresses.index');
        Route::post('/me/addresses', [CustomerProfileController::class, 'storeAddress'])->name('customer.addresses.store');
        Route::patch('/me/addresses/{id}', [CustomerProfileController::class, 'updateAddress'])->name('customer.addresses.update');
        Route::post('/me/addresses/{id}/default', [CustomerProfileController::class, 'setDefaultAddress'])->name('customer.addresses.default');
        Route::delete('/me/addresses/{id}', [CustomerProfileController::class, 'destroyAddress'])->name('customer.addresses.destroy');
        Route::get('/me/notifications', [CustomerProfileController::class, 'notifications'])->name('customer.notifications.index');
        Route::post('/me/notifications/{id}/read', [CustomerProfileController::class, 'markNotificationRead'])->name('customer.notifications.read');

        // Customer Comment on CMS Post
        Route::post('/posts/{id}/comments', [PublicContentController::class, 'submitComment'])->name('cms.public.posts.comment');

        // Customer Cart & Checkout
        Route::post('/carts', [CustomerCartController::class, 'open'])->name('customer.carts.open');
        Route::get('/carts/{id}', [CustomerCartController::class, 'show'])->name('customer.carts.show');
        Route::put('/carts/{id}/items/{skuId}', [CustomerCartController::class, 'putItem'])->name('customer.carts.items.put');
        Route::post('/carts/{id}/quote', [CustomerCartController::class, 'quote'])->name('customer.carts.quote');

        // Customer Orders & Returns
        Route::get('/me/orders', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
        Route::post('/orders', [CustomerOrderController::class, 'store'])->name('customer.orders.store');
        Route::get('/orders/{id}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
        Route::post('/orders/{id}/cancel', [CustomerOrderController::class, 'cancel'])->name('customer.orders.cancel');
        Route::post('/returns', [CustomerOrderController::class, 'requestReturn'])->name('customer.returns.store');
    });

    /*
    |--------------------------------------------------------------------------
    | 3. CMS Management Endpoints (/api/v1/cms/*)
    |--------------------------------------------------------------------------
    */
    Route::prefix('cms')->middleware([ApiSession::class, StaffAccess::class])->name('cms.')->group(function (): void {
        Route::get('/categories', [CmsPostCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CmsPostCategoryController::class, 'store'])->name('categories.store');
        Route::patch('/categories/{id}', [CmsPostCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{id}', [CmsPostCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/posts', [CmsPostController::class, 'index'])->name('posts.index');
        Route::get('/posts/{id}', [CmsPostController::class, 'show'])->name('posts.show');
        Route::post('/posts', [CmsPostController::class, 'store'])->name('posts.store');
        Route::patch('/posts/{id}', [CmsPostController::class, 'update'])->name('posts.update');
        Route::post('/posts/{id}/publish', [CmsPostController::class, 'publish'])->name('posts.publish');
        Route::post('/posts/{id}/archive', [CmsPostController::class, 'archive'])->name('posts.archive');

        Route::get('/comments', [CmsCommentController::class, 'index'])->name('comments.index');
        Route::patch('/comments/{id}/moderate', [CmsCommentController::class, 'moderate'])->name('comments.moderate');

        Route::get('/banners', [CmsBannerController::class, 'index'])->name('banners.index');
        Route::post('/banners', [CmsBannerController::class, 'store'])->name('banners.store');
        Route::patch('/banners/{id}', [CmsBannerController::class, 'update'])->name('banners.update');
        Route::delete('/banners/{id}', [CmsBannerController::class, 'destroy'])->name('banners.destroy');

        Route::get('/pages', [CmsContentPageController::class, 'index'])->name('pages.index');
        Route::post('/pages', [CmsContentPageController::class, 'store'])->name('pages.store');
        Route::patch('/pages/{id}', [CmsContentPageController::class, 'update'])->name('pages.update');
    });

    /*
    |--------------------------------------------------------------------------
    | 4. Admin Operations Endpoints (/api/v1/admin/*)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->middleware([ApiSession::class, StaffAccess::class])->name('admin.')->group(function (): void {
        // Branches & Locations
        Route::get('/branches', [AdminBranchController::class, 'index'])->name('branches.index');
        Route::get('/branches/{id}', [AdminBranchController::class, 'show'])->name('branches.show');
        Route::post('/branches', [AdminBranchController::class, 'store'])->name('branches.store');
        Route::patch('/branches/{id}', [AdminBranchController::class, 'update'])->name('branches.update');
        Route::put('/branches/{id}/business-hours', [AdminBranchController::class, 'updateBusinessHours'])->name('branches.hours');
        Route::post('/branches/{id}/date-overrides', [AdminBranchController::class, 'saveDateOverride'])->name('branches.date_overrides');
        Route::post('/branches/{id}/stock-locations', [AdminBranchController::class, 'storeStockLocation'])->name('branches.stock_locations');
        Route::put('/branches/{id}/settings', [AdminBranchController::class, 'upsertSetting'])->name('branches.settings');

        // Users, Roles, Permissions & Staff Assignments
        Route::get('/users', [AdminUserAndRoleController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminUserAndRoleController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{id}', [AdminUserAndRoleController::class, 'updateUser'])->name('users.update');
        Route::get('/users/{userId}/sessions', [AdminUserAndRoleController::class, 'userSessions'])->name('users.sessions');
        Route::post('/users/{userId}/sessions/{sessionId}/revoke', [AdminUserAndRoleController::class, 'revokeUserSession'])->name('users.sessions.revoke');

        Route::get('/roles', [AdminUserAndRoleController::class, 'roles'])->name('roles.index');
        Route::post('/roles', [AdminUserAndRoleController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{id}/permissions', [AdminUserAndRoleController::class, 'syncRolePermissions'])->name('roles.permissions.sync');
        Route::get('/permissions', [AdminUserAndRoleController::class, 'permissions'])->name('permissions.index');
        Route::post('/permissions', [AdminUserAndRoleController::class, 'storePermission'])->name('permissions.store');
        Route::get('/branch-users', [AdminUserAndRoleController::class, 'branchStaff'])->name('branch_users.index');
        Route::post('/branch-users', [AdminUserAndRoleController::class, 'assignBranchStaff'])->name('branch_users.store');

        // Catalog & Branch Pricing
        Route::get('/brands', [AdminCatalogController::class, 'brands'])->name('brands.index');
        Route::post('/brands', [AdminCatalogController::class, 'storeBrand'])->name('brands.store');
        Route::get('/categories', [AdminCatalogController::class, 'categories'])->name('categories.index');
        Route::post('/categories', [AdminCatalogController::class, 'storeCategory'])->name('categories.store');
        Route::get('/units', [AdminCatalogController::class, 'units'])->name('units.index');
        Route::post('/units', [AdminCatalogController::class, 'storeUnit'])->name('units.store');
        Route::get('/resources', [ImageController::class, 'index'])->name('resources.index');
        Route::post('/resources', [ImageController::class, 'store'])->name('resources.store');
        Route::post('/products/{productId}/images', [ImageController::class, 'attach'])->name('products.images.store');
        Route::delete('/products/{productId}/images/{linkId}', [ImageController::class, 'detach'])->name('products.images.destroy');

        Route::get('/products', [AdminCatalogController::class, 'products'])->name('products.index');
        Route::get('/products/{id}', [AdminCatalogController::class, 'showProduct'])->name('products.show');
        Route::post('/products', [AdminCatalogController::class, 'storeProduct'])->name('products.store');
        Route::patch('/products/{id}', [AdminCatalogController::class, 'updateProduct'])->name('products.update');
        Route::post('/products/{productId}/variants', [AdminCatalogController::class, 'storeVariant'])->name('products.variants.store');
        Route::put('/branches/{branchId}/variants/{variantId}', [AdminCatalogController::class, 'configureBranchProduct'])->name('branches.variants.configure');
        Route::post('/branches/{branchId}/variants/{variantId}/prices', [AdminCatalogController::class, 'scheduleBranchPrice'])->name('branches.variants.prices');

        // Purchasing & Inventory
        Route::get('/suppliers', [AdminInventoryController::class, 'suppliers'])->name('suppliers.index');
        Route::post('/suppliers', [AdminInventoryController::class, 'storeSupplier'])->name('suppliers.store');
        Route::get('/purchase-orders', [AdminInventoryController::class, 'purchaseOrders'])->name('purchase_orders.index');
        Route::post('/purchase-orders', [AdminInventoryController::class, 'storePurchaseOrder'])->name('purchase_orders.store');
        Route::get('/inventory/balances', [AdminInventoryController::class, 'balances'])->name('inventory.balances');
        Route::post('/inventory/lots', [AdminInventoryController::class, 'upsertLot'])->name('inventory.lots.store');
        Route::get('/inventory/documents', [AdminInventoryController::class, 'documents'])->name('inventory.documents.index');
        Route::post('/inventory/documents', [AdminInventoryController::class, 'storeDocument'])->name('inventory.documents.store');
        Route::post('/inventory/documents/{id}/post', [AdminInventoryController::class, 'postDocument'])->name('inventory.documents.post');
        Route::get('/inventory/transfers', [AdminInventoryController::class, 'transfers'])->name('inventory.transfers.index');
        Route::post('/inventory/transfers', [AdminInventoryController::class, 'storeTransfer'])->name('inventory.transfers.store');
        Route::get('/inventory/stock-counts', [AdminInventoryController::class, 'stockCounts'])->name('inventory.stock_counts.index');
        Route::post('/inventory/stock-counts', [AdminInventoryController::class, 'storeStockCount'])->name('inventory.stock_counts.store');
        Route::post('/inventory/stock-counts/{id}/approve', [AdminInventoryController::class, 'approveStockCount'])->name('inventory.stock_counts.approve');

        // Orders, Returns, Refunds, Deliveries & COD
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{id}/status', [AdminOrderController::class, 'transitionStatus'])->name('orders.status');
        Route::get('/returns', [AdminOrderController::class, 'returns'])->name('returns.index');
        Route::post('/returns/{id}/approve', [AdminOrderController::class, 'approveReturn'])->name('returns.approve');
        Route::post('/refunds', [AdminOrderController::class, 'storeRefund'])->name('refunds.store');
        Route::get('/deliveries', [AdminOrderController::class, 'deliveries'])->name('deliveries.index');
        Route::post('/deliveries/{deliveryId}/assign', [AdminOrderController::class, 'assignShipper'])->name('deliveries.assign');
        Route::post('/cod-settlements', [AdminOrderController::class, 'storeCodSettlement'])->name('cod_settlements.store');

        // Promotions & Coupons
        Route::get('/promotions', [AdminPromotionController::class, 'promotions'])->name('promotions.index');
        Route::post('/promotions', [AdminPromotionController::class, 'storePromotion'])->name('promotions.store');
        Route::patch('/promotions/{id}', [AdminPromotionController::class, 'updatePromotion'])->name('promotions.update');
        Route::get('/coupons', [AdminPromotionController::class, 'coupons'])->name('coupons.index');
        Route::post('/coupons', [AdminPromotionController::class, 'storeCoupon'])->name('coupons.store');

        // CRM, Membership & Loyalty
        Route::get('/customers', [AdminCrmController::class, 'customers'])->name('customers.index');
        Route::get('/customers/{id}', [AdminCrmController::class, 'showCustomer'])->name('customers.show');
        Route::put('/customers/{customerId}/tags', [AdminCrmController::class, 'syncCustomerTags'])->name('customers.tags.sync');
        Route::post('/customers/{customerId}/notes', [AdminCrmController::class, 'storeCustomerNote'])->name('customers.notes.store');
        Route::post('/customers/{customerId}/loyalty/adjust', [AdminCrmController::class, 'adjustLoyaltyPoints'])->name('customers.loyalty.adjust');
        Route::get('/membership-tiers', [AdminCrmController::class, 'membershipTiers'])->name('membership_tiers.index');
        Route::post('/membership-tiers', [AdminCrmController::class, 'storeMembershipTier'])->name('membership_tiers.store');
        Route::get('/customer-tags', [AdminCrmController::class, 'tags'])->name('customer_tags.index');
        Route::post('/customer-tags', [AdminCrmController::class, 'storeTag'])->name('customer_tags.store');

        // POS Terminals, Shifts, Audit Logs & App Settings
        Route::get('/pos/terminals', [AdminPosController::class, 'terminals'])->name('pos.terminals.index');
        Route::post('/pos/terminals', [AdminPosController::class, 'storeTerminal'])->name('pos.terminals.store');
        Route::get('/pos/shifts', [AdminPosController::class, 'shifts'])->name('pos.shifts.index');
        Route::post('/pos/shifts/open', [AdminPosController::class, 'openShift'])->name('pos.shifts.open');
        Route::post('/pos/shifts/{shiftId}/cash-movements', [AdminPosController::class, 'recordCashMovement'])->name('pos.shifts.cash_movements');
        Route::post('/pos/shifts/{shiftId}/close', [AdminPosController::class, 'closeShift'])->name('pos.shifts.close');
        Route::get('/audit-logs', [AdminPosController::class, 'auditLogs'])->name('audit_logs.index');
        Route::get('/settings', [AdminPosController::class, 'appSettings'])->name('settings.index');
        Route::put('/settings', [AdminPosController::class, 'upsertAppSetting'])->name('settings.upsert');

        // System Settings (seting_system with DB + Cache)
        Route::get('/seting-system', [AdminSetingSystemController::class, 'index'])->name('seting_system.index');
        Route::get('/seting-system/{key}', [AdminSetingSystemController::class, 'show'])->name('seting_system.show');
        Route::post('/seting-system', [AdminSetingSystemController::class, 'store'])->name('seting_system.store');
        Route::put('/seting-system', [AdminSetingSystemController::class, 'store'])->name('seting_system.upsert');
        Route::delete('/seting-system/{key}', [AdminSetingSystemController::class, 'destroy'])->name('seting_system.destroy');
    });
});
