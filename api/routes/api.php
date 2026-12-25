<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\BranchController as AdminBranchController;
use App\Http\Controllers\Admin\CatalogController as AdminCatalogController;
use App\Http\Controllers\Admin\CrmController as AdminCrmController;
use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\InventoryController as AdminInventoryController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PosController as AdminPosController;
use App\Http\Controllers\Admin\PromotionController as AdminPromotionController;
use App\Http\Controllers\Admin\SetingSystemController as AdminSetingSystemController;
use App\Http\Controllers\Admin\UserAndRoleController as AdminUserAndRoleController;
use App\Http\Controllers\Admin\WebOperationsController;
use App\Http\Controllers\Cms\BannerController as CmsBannerController;
use App\Http\Controllers\Cms\CommentController as CmsCommentController;
use App\Http\Controllers\Cms\ContentPageController as CmsContentPageController;
use App\Http\Controllers\Cms\EditorialController;
use App\Http\Controllers\Cms\PostCategoryController as CmsPostCategoryController;
use App\Http\Controllers\Cms\PostController as CmsPostController;
use App\Http\Controllers\Cms\PublicContentController;
use App\Http\Controllers\Customer\AuthController as CustomerAuthController;
use App\Http\Controllers\Customer\CartController as CustomerCartController;
use App\Http\Controllers\Customer\CatalogController as CustomerCatalogController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\ProfileAndAddressController as CustomerProfileController;
use App\Http\Controllers\ShipperDeliveryController as Trip;
use App\Http\Controllers\ShipperSessionController as Shift;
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
        Route::post('recover', [\App\Http\Controllers\Customer\AccountSecurityController::class, 'recover'])->middleware(['web', 'throttle:8,1,account-recover']);
        Route::post('reset', [\App\Http\Controllers\Customer\AccountSecurityController::class, 'reset'])->middleware(['web', 'throttle:10,1,account-reset']);
        Route::post('/register', [CustomerAuthController::class, 'register'])->middleware(['web', 'throttle:10,1,register'])->name('customer.auth.register');
        Route::post('/web/login', [CustomerAuthController::class, 'login'])->middleware(['web', 'throttle:store-login'])->name('customer.auth.web_login');
        Route::post('/customer/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1,register')->name('customer.app.register');
        Route::post('/customer/login', [CustomerAuthController::class, 'login'])->middleware('throttle:store-login')->name('customer.app.login');
        Route::post('/customer/refresh', [CustomerAuthController::class, 'refresh'])->middleware('throttle:60,1,refresh')->name('customer.app.refresh');
        Route::post('/mobile/login', [CustomerAuthController::class, 'login'])->middleware('throttle:store-login')->name('customer.auth.mobile_login');
        Route::post('/mobile/refresh', [CustomerAuthController::class, 'refresh'])->middleware('throttle:60,1,refresh')->name('customer.auth.mobile_refresh');
    });

    foreach (['challenge', 'login', 'refresh'] as $op) {
        Route::post("shipper/$op", [Shift::class, $op])->middleware("throttle:15,1,shipper-$op");
    }
    Route::middleware(Shift::class)->group(function () {
        Route::match(['get', 'post'], 'shipper/shift', [Shift::class, 'shift']);
        Route::post('shipper/device', [Shift::class, 'device']);
        Route::post('shipper/logout', [Shift::class, 'logout']);
        Route::get('deliveries/{deliveryId?}', [Trip::class, 'index']);
        Route::post('deliveries/{deliveryId}/{action}', [Trip::class, 'change'])->whereIn('action', ['claim', 'release', 'issues', 'complete'])->middleware('throttle:30,1,trip');
    });
    Route::post('counter/pair', [\App\Http\Controllers\CounterController::class, 'pair'])->middleware('throttle:8,1,pair');
    Route::get('counter/display', [\App\Http\Controllers\CounterController::class, 'display']);
    Route::middleware(ApiSession::class)->group(function (): void {
        Route::prefix('partners')->name('partners.')->controller(\App\Http\Controllers\PartnerController::class)->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('channels', 'toggle')->name('channels');
            Route::post('batches', 'batch')->name('batches');
            Route::post('issues/{entry}', 'resolve')->whereNumber('entry')->name('resolve');
        });

        Route::get('extensions', [\App\Http\Controllers\ExtensionController::class,'index'])->name('extensions.index');
        Route::post('extensions/{action}', [\App\Http\Controllers\ExtensionController::class,'change'])->name('extensions.change');
        Route::get('counter/catalog', [\App\Http\Controllers\CounterController::class,'catalog'])->name('counter.catalog');
        Route::get('counter', [\App\Http\Controllers\CounterController::class, 'index'])->name('counter.index');
        Route::post('counter/{action}', [\App\Http\Controllers\CounterController::class, 'change'])->where('action','register|offline-void|offline|open|pairing|scan|quantity|member|discount|reset|otp|intent|cancel-intent|confirm|void|pay|print|return|refund|movement|cod|close|approve')->name('counter.change');
        Route::match(['get', 'patch'], '/me/preferences', [CustomerProfileController::class, 'preferences'])->name('customer.preferences');
        Route::put('/me/device', [CustomerProfileController::class, 'device'])->name('customer.device');
        Route::post('/me/verify', [\App\Http\Controllers\Customer\AccountSecurityController::class, 'verify'])->middleware('throttle:12,1,account-verify')->name('customer.verify');
        Route::get('/me', [CustomerAuthController::class, 'me'])->name('customer.me');
        Route::post('/auth/revoke-group', [CustomerAuthController::class, 'revokeGroup'])->middleware('throttle:5,1')->name('customer.sessions.group');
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

        Route::post('/comments/{id}/report', [EditorialController::class, 'report'])->name('customer.comments.report');

        Route::post('/me/points/challenge', [WebOperationsController::class, 'challenge'])->middleware('throttle:5,1')->name('customer.points.challenge');
        Route::get('/me/loyalty', [WebOperationsController::class, 'loyalty'])->name('customer.loyalty');
        Route::post('/me/deliveries/{id}/event', [WebOperationsController::class, 'delivery'])->name('staff.delivery.event');

        // Customer Cart & Checkout
        Route::post('/carts', [CustomerCartController::class, 'open'])->name('customer.carts.open');
        Route::get('/carts/{id}', [CustomerCartController::class, 'show'])->name('customer.carts.show');
        Route::put('/carts/{id}/items/{skuId}', [CustomerCartController::class, 'putItem'])->name('customer.carts.items.put');
        Route::post('/carts/{id}/quote', [CustomerCartController::class, 'quote'])->name('customer.carts.quote');

        // Customer Orders & Returns
        Route::get('/me/orders', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
        Route::post('/orders', [CustomerOrderController::class, 'store'])->name('customer.orders.store');
        Route::get('/orders/lookup', [CustomerOrderController::class, 'lookup'])->name('customer.orders.lookup');
        Route::get('/orders/{id}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
        Route::post('/orders/{id}/cancel', [CustomerOrderController::class, 'cancel'])->name('customer.orders.cancel');
        Route::post('/orders/{id}/support', [CustomerOrderController::class, 'support'])->name('customer.orders.support');
        Route::post('/returns', [CustomerOrderController::class, 'requestReturn'])->name('customer.returns.store');
    });

    /*
    |--------------------------------------------------------------------------
    | 3. CMS Management Endpoints (/api/v1/cms/*)
    |--------------------------------------------------------------------------
    */
    Route::prefix('cms')->middleware([ApiSession::class, StaffAccess::class])->name('cms.')->group(function (): void {
        Route::get('/posts/{id}/revisions', [EditorialController::class, 'revisions'])->name('posts.revisions');
        Route::post('/posts/{id}/revisions/{revision}/restore', [EditorialController::class, 'restore'])->name('posts.restore');
        Route::get('/reports', [EditorialController::class, 'reports'])->name('reports.index');
        Route::post('/reports/{id}/resolve', [EditorialController::class, 'resolve'])->name('reports.resolve');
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
        Route::get('/sales-report', [WebOperationsController::class, 'report'])->name('sales.report');
        Route::get('/lot-alerts', [WebOperationsController::class, 'alerts'])->name('inventory.alerts');
        Route::get('/payments', [WebOperationsController::class, 'payments'])->name('payments.index');
        Route::post('/payments/{id}/record', [WebOperationsController::class, 'payment'])->name('payments.record');
        Route::get('/payment-events', [WebOperationsController::class, 'events'])->name('payments.events');
        Route::post('/returns/{id}/reject', [WebOperationsController::class, 'reject'])->name('returns.reject');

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
        Route::patch('/brands/{id}', [MasterDataController::class, 'updateBrand'])->whereNumber('id')->name('brands.update');
        Route::delete('/brands/{id}', [MasterDataController::class, 'destroy'])->whereNumber('id')->name('brands.destroy');
        Route::get('/categories', [AdminCatalogController::class, 'categories'])->name('categories.index');
        Route::post('/categories', [AdminCatalogController::class, 'storeCategory'])->name('categories.store');
        Route::patch('/categories/{id}', [MasterDataController::class, 'updateCategory'])->whereNumber('id')->name('categories.update');
        Route::delete('/categories/{id}', [MasterDataController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');
        Route::get('/units', [AdminCatalogController::class, 'units'])->name('units.index');
        Route::post('/units', [AdminCatalogController::class, 'storeUnit'])->name('units.store');
        Route::patch('/units/{id}', [MasterDataController::class, 'updateUnit'])->whereNumber('id')->name('units.update');
        Route::delete('/units/{id}', [MasterDataController::class, 'destroy'])->whereNumber('id')->name('units.destroy');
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
        Route::get('/branches/{branchId}/variants/{variantId}/prices', [AdminCatalogController::class, 'prices'])->name('branches.variants.history');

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
        Route::get('/inventory/transfers/locations', [AdminInventoryController::class, 'transferLocations'])->name('inventory.transfers.locations');
        Route::get('/inventory/transfers', [AdminInventoryController::class, 'transfers'])->name('inventory.transfers.index');
        Route::post('/inventory/transfers', [AdminInventoryController::class, 'storeTransfer'])->name('inventory.transfers.store');
        Route::post('/inventory/transfers/{id}/dispatch', [AdminInventoryController::class, 'transitionTransfer'])->whereNumber('id')->name('inventory.transfers.dispatch');
        Route::post('/inventory/transfers/{id}/receive', [AdminInventoryController::class, 'transitionTransfer'])->whereNumber('id')->name('inventory.transfers.receive');
        Route::post('/inventory/transfers/{id}/resolve', [AdminInventoryController::class, 'transitionTransfer'])->whereNumber('id')->name('inventory.transfers.resolve');
        Route::post('/inventory/transfers/{id}/cancel', [AdminInventoryController::class, 'transitionTransfer'])->whereNumber('id')->name('inventory.transfers.cancel');
        Route::get('/inventory/stock-counts', [AdminInventoryController::class, 'stockCounts'])->name('inventory.stock_counts.index');
        Route::post('/inventory/stock-counts', [AdminInventoryController::class, 'storeStockCount'])->name('inventory.stock_counts.store');
        Route::post('/inventory/stock-counts/{id}/approve', [AdminInventoryController::class, 'approveStockCount'])->name('inventory.stock_counts.approve');

        // Orders, Returns, Refunds, Deliveries & COD
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{id}/status', [AdminOrderController::class, 'transitionStatus'])->name('orders.status');
        Route::post('/orders/{id}/support', [AdminOrderController::class, 'answer'])->name('orders.answer');
        Route::post('/orders/{id}/pack', [AdminOrderController::class, 'pack'])->name('orders.pack');
        Route::get('/returns', [AdminOrderController::class, 'returns'])->name('returns.index');
        Route::get('/returns/{id}/proof', [AdminOrderController::class, 'proof'])->name('returns.proof');
        Route::post('/returns/{id}/approve', [AdminOrderController::class, 'approveReturn'])->name('returns.approve');
        Route::post('/refunds', [AdminOrderController::class, 'storeRefund'])->name('refunds.store');
        Route::get('/deliveries/staff', [AdminOrderController::class, 'staff'])->name('deliveries.staff');
        Route::get('/deliveries', [AdminOrderController::class, 'deliveries'])->name('deliveries.index');
        Route::get('/deliveries/{deliveryId}/proof', [Trip::class, 'proof'])->name('deliveries.proof');
        Route::post('/deliveries/{deliveryId}/resolve', [Trip::class, 'resolve'])->name('deliveries.resolve');
        Route::post('/deliveries/{deliveryId}/{action}', [Trip::class, 'change'])->whereIn('action', ['offer', 'handover', 'retry', 'return', 'receive', 'approve', 'reject'])->name('deliveries.manage');
        Route::post('/deliveries/{deliveryId}/assign', [AdminOrderController::class, 'assignShipper'])->name('deliveries.assign');
        Route::post('/cod-settlements', [AdminOrderController::class, 'storeCodSettlement'])->name('cod_settlements.store');

        // Promotions & Coupons
        Route::get('/promotions', [AdminPromotionController::class, 'promotions'])->name('promotions.index');
        Route::post('/promotions', [AdminPromotionController::class, 'storePromotion'])->name('promotions.store');
        Route::patch('/promotions/{id}', [AdminPromotionController::class, 'updatePromotion'])->name('promotions.update');
        Route::get('/coupons', [AdminPromotionController::class, 'coupons'])->name('coupons.index');
        Route::post('/coupons', [AdminPromotionController::class, 'storeCoupon'])->name('coupons.store');

        Route::patch('/coupons/{id}', [AdminPromotionController::class, 'updateCoupon'])->name('coupons.update');
        Route::delete('/coupons/{id}', [AdminPromotionController::class, 'destroyCoupon'])->name('coupons.destroy');
        Route::delete('/promotions/{id}', [AdminPromotionController::class, 'destroyPromotion'])->name('promotions.destroy');

        // CRM, Membership & Loyalty
        Route::get('/customers', [AdminCrmController::class, 'customers'])->name('customers.index');
        Route::get('/customers/{id}', [AdminCrmController::class, 'showCustomer'])->name('customers.show');
        Route::put('/customers/{customerId}/tags', [AdminCrmController::class, 'syncCustomerTags'])->name('customers.tags.sync');
        Route::post('/customers/{customerId}/notes', [AdminCrmController::class, 'storeCustomerNote'])->name('customers.notes.store');
        Route::post('/customers/{customerId}/loyalty/adjust', [AdminCrmController::class, 'adjustLoyaltyPoints'])->name('customers.loyalty.adjust');
        Route::get('/membership-tiers', [AdminCrmController::class, 'membershipTiers'])->name('membership_tiers.index');
        Route::post('/membership-tiers', [AdminCrmController::class, 'storeMembershipTier'])->name('membership_tiers.store');
        Route::patch('/membership-tiers/{id}', [MasterDataController::class, 'updateMembershipTier'])->whereNumber('id')->name('membership_tiers.update');
        Route::delete('/membership-tiers/{id}', [MasterDataController::class, 'destroy'])->whereNumber('id')->name('membership_tiers.destroy');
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
