<?php

use Illuminate\Http\Request;
use App\Http\Controllers\Api\WhatsAppController;
use App\Http\Controllers\Api\PinPointSMSController;
use App\Http\Controllers\Api\AvocadoController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ZeoniqController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Api\RazorpayController;
use App\Http\Controllers\Api\CurlecController;
use App\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ZeoniqDiscountController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\Api\JWTController;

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

Route::prefix('whatsapp')->group(function () {
    Route::post('/generate/otp', [WhatsAppController::class, 'getOtp']);
    Route::post('/validate/otp', [WhatsAppController::class, 'validateOtp']);
    Route::get('/generate/token', [WhatsAppController::class, 'exchangeToken']);
    Route::get('/register/certificate', [WhatsAppController::class, 'registerCertificate']);
    Route::post('/register', [WhatsAppController::class, 'requestRegistration']);
    Route::get('/verify-setup', [WhatsAppController::class, 'verifySetup']);
    Route::get('/check-permissions', [WhatsAppController::class, 'checkPermissions']);
});

//refresh token
Route::post('/refresh-token', [JWTController::class, 'refreshToken']);
Route::get('/dev/get-token-force/{user_id}', [JWTController::class, 'getToken']);

Route::prefix('pinpoint')->group(function () {
    Route::post('/generate/otp', [PinPointSMSController::class, 'getOtp']);
});


Route::prefix('avocado')->group(function () {

    Route::post('/customer/{countryCode}/{mobileNo}', [AvocadoController::class, 'getCustomerDataByNumber'])->name('avocado.customer.data.mobile_number');
    Route::post('/customer/{customerId}', [AvocadoController::class, 'getCustomerDataByCustomerId'])->name('avocado.customer.data.id');
    Route::post('/store/customer/data', [AvocadoController::class, 'storeCustomerData'])->name('avocado.customer.store');
    Route::post('/update/customer/pdpa', [AvocadoController::class, 'updateCustomerPDPA'])->name('avocado.customer.update');
    Route::post('/merchant/pdpa', [AvocadoController::class, 'getMerchantPDPA'])->name('avocado.merchant.pdpa');
    Route::get('/generate/token', [AvocadoController::class, 'generateToken'])->name('avocado.generate.token');
    Route::get('/generate-multi-commit-id', [AvocadoController::class, 'getMulticommitID'])->name('avocado.generate.multi.commit.id');
    Route::post('/transact/topup-multi-commit/{orderRefId}', [AvocadoController::class, 'topUpMulticommit'])->name('avocado.transact.topup.multi.commit');
    Route::post('/transact/redemption-multi-commit', [AvocadoController::class, 'redemptionMulticommit'])->name('avocado.transact.redemption.multi.commit');
    Route::post('/transact/combined-multi-commit', [AvocadoController::class, 'processCombinedTopUpRedemption'])->name('avocado.transact.combined.multi.commit');
    Route::get('/obtain/merchant/campaign/list', [AvocadoController::class, 'getMerchantCampaignList'])->name('avocado.obtain.merchant.campaign.list');
    Route::post('/check/customer/welcome/voucher/{customer_id}', [AvocadoController::class, 'checkCustomerWelcomeVoucher'])->name('avocado.check.customer.welcome.voucher');

    //add middleware jwt.auth
    Route::middleware('jwt.auth')->group(function () {
        Route::get('/obtain/single/redeem/item/{customer_id}', [AvocadoController::class, 'getSingleRedeem'])->name('avocado.obtain.single.redeem');
        Route::post('/redeem/item', [AvocadoController::class, 'redeemItem'])->name('avocado.redeem.item');
        Route::get('/obtain/single/voucher/{customer_id}', [AvocadoController::class, 'getSingleVoucher'])->name('avocado.obtain.single.voucher');
        Route::post('/activate/voucher', [AvocadoController::class, 'activateVoucher'])->name('avocado.activate.voucher');
    });

    //removed from jwt
    Route::get('/reward/points/{mobile_no}', [AvocadoController::class, 'getRewardPoints'])->name('avocado.reward.points');
    Route::get('/obtain/redeem/items/{customer_id}', [AvocadoController::class, 'getRedeemList'])->name('avocado.obtain.redeem.list');
    Route::get('/obtain/vouchers/list/{customer_id}', [AvocadoController::class, 'getVouchersList'])->name('avocado.obtain.vouchers.list');



    Route::get('/merchant/outlet/id', [AvocadoController::class, 'getMerchantOutlet'])->name('avocado.merchant.outlet.id');
    
    // Admin route for voiding welcome voucher transactions
    Route::post('/void/welcome-voucher-transactions', [AvocadoController::class, 'voidWelcomeVoucherTransactions'])->name('avocado.void.welcome.voucher.transactions');
    
    // Admin route for exporting welcome voucher transactions to CSV
    Route::get('/export/welcome-voucher-transactions-csv', [AvocadoController::class, 'exportWelcomeVoucherTransactionsCsv'])->name('avocado.export.welcome.voucher.transactions.csv');

});

Route::prefix('menu')->group(function () {
    // Route::middleware('jwt.auth')->group(function () {
    Route::get('/getmenu', [MenuController::class, 'getMenu'])->name('menu.getmenu');
    // });
});

Route::prefix('bannerimages')->group(function () {

    Route::get('/', [PageController::class, 'getBannerImages']);
});

Route::get('/products', [ProductController::class, 'index']);

Route::prefix('zeoniq')->group(function () {
    Route::prefix('fullopenapi')->group(function () {
        Route::post('/products', [ZeoniqController::class, 'getProductItems']);
        Route::post('/brands', [ZeoniqController::class, 'getProductBrands']);
        Route::post('/categories', [ZeoniqController::class, 'getProductCategories']);
        Route::post('/departments', [ZeoniqController::class, 'getProductDepartments']);
        Route::post('/groups', [ZeoniqController::class, 'getProductGroups']);
        Route::post('/classes', [ZeoniqController::class, 'getProductClasses']);
        Route::post('/seasons', [ZeoniqController::class, 'getProductSeasons']);
        Route::post('/colors', [ZeoniqController::class, 'getProductColors']);
        Route::post('/sizes', [ZeoniqController::class, 'getProductSizes']);
        Route::post('/uoms', [ZeoniqController::class, 'getProductUOMs']);
        Route::post('/attributes', [ZeoniqController::class, 'getProductAttributes']);
        Route::post('/user-defines', [ZeoniqController::class, 'getProductUserDefines']);
        Route::post('/locations', [ZeoniqController::class, 'getLocations']);
        Route::post('/discounts', [ZeoniqController::class, 'getDiscounts']);
        Route::post('/pos', [ZeoniqController::class, 'getPos']);
        Route::post('/pos-users', [ZeoniqController::class, 'getPosUsers']);
        Route::post('/customers', [ZeoniqController::class, 'getCustomers']);
        Route::post('/suppliers', [ZeoniqController::class, 'getSuppliers']);
        Route::post('/payment-terms', [ZeoniqController::class, 'getPaymentTerms']);
        Route::post('/currencies', [ZeoniqController::class, 'getCurrencies']);
        Route::post('/tenders', [ZeoniqController::class, 'getTenders']);
        Route::post('/taxes', [ZeoniqController::class, 'getTaxes']);
        Route::post('/product-modifiers', [ZeoniqController::class, 'getProductModifiers']);
        Route::post('/price-lists', [ZeoniqController::class, 'getPriceLists']);
        Route::post('/price-list-conditions', [ZeoniqController::class, 'getPriceListConditions']);
        Route::post('/voucher-types', [ZeoniqController::class, 'getVoucherTypes']);
        Route::post('/vouchers', [ZeoniqController::class, 'getVouchers']);
    });

    Route::prefix('external-order')->group(function () {
        Route::get('/menu', [ZeoniqController::class, 'getMenu']);
        Route::get('/blocked-items', [ZeoniqController::class, 'getBlockedItems']);
        Route::post('/menu-notify', [ZeoniqController::class, 'handleMenuNotify'])->name('zeoniq.webhook.menu_notify');
        Route::post('/push-order-status', [ZeoniqController::class, 'handlePushOrderStatus'])->name('zeoniq.webhook.push_order_status');
        Route::post('/submit-order', [ZeoniqController::class, 'submitOrder']);
        Route::post('/submit-large-discount-order', [ZeoniqController::class, 'submitLargeDiscountOrder']);
    }); 

    Route::prefix('app')->group(function () {

        //removed from jwt
        Route::get('/menu/{outletId}', [ZeoniqController::class, 'getMenuByOutletId']);
        Route::post('/nearest-location', [ZeoniqController::class, 'getNearestLocation']);
        Route::get('/cart', [CartController::class, 'getUserCart']);
        Route::delete('/cart', [CartController::class, 'clearCart']);
        Route::post('/update-customer-location', [ZeoniqController::class, 'updateCustomerLocation']);
        Route::post('/order-again', [ZeoniqController::class, 'orderAgain']);
        Route::get('/customer', [CustomerController::class, 'getProfile']);
        Route::get('/discounts', [ZeoniqController::class, 'getDiscountList']);


        Route::middleware('jwt.auth')->group(function () {
            Route::post('/search-location', [ZeoniqController::class, 'searchLocation']);
            Route::get('/product/{id}', [ZeoniqController::class, 'getProduct']);
            
            Route::post('/outlets', [ZeoniqController::class, 'getOutlets']);
            Route::get('/states', [ZeoniqController::class, 'getStates']);
            Route::post('/outlet/{state}', [ZeoniqController::class, 'getLocationsByState']);
            Route::post('/customer', [CustomerController::class, 'updateProfile']);
            Route::post('/cart/add', [CartController::class, 'addToCart']);
            Route::patch('/cart/{cart}/quantity', [CartController::class, 'updateQuantity']);
            Route::delete('/cart/{cart}', [CartController::class, 'removeFromCart']);
            Route::post('/cart/all', [CartController::class, 'clearCartAll']);
            Route::put('/cart/{cart}/modifiers', [CartController::class, 'updateCartModifiers'])->name('cart.update.modifiers');
            Route::post('/cart/apply-discount', [CartController::class, 'applyDiscount']);
            Route::post('/reorder-again', [ZeoniqController::class, 'reorderAgain']);
            
            Route::post('/order-history', [TransactionController::class, 'orderHistory']);
            Route::post('/order-details', [TransactionController::class, 'orderDetails']);

            // Discount routes
            Route::post('/discount/redeem', [ZeoniqDiscountController::class, 'redeem']);
            Route::post('/discount/itemized-redeem', [ZeoniqDiscountController::class, 'itemized_redeem']);
            Route::post('/discount/batch-itemized-redeem', [ZeoniqDiscountController::class, 'batch_itemized_redeem']);
            Route::post('/discount/record-redemption', [ZeoniqDiscountController::class, 'recordOrderRedemption']);
            Route::post('/discount/remove', [ZeoniqDiscountController::class, 'removeDiscount']);
            Route::post('/discount/remove-itemized', [ZeoniqDiscountController::class, 'removeDiscountItemized']);
            
            // Debug routes
            Route::get('/debug/cart-discount', [ZeoniqController::class, 'debugCartDiscount']);

            // Vote routes
            Route::post('/customer/set-vote', [CustomerController::class, 'setVote']);
            Route::get('/customer/get-vote', [CustomerController::class, 'getVote']);
        });

    });

    

    Route::prefix('test')->group(function () {
        Route::get('/order-form', [ZeoniqController::class, 'showOrderForm']);
        Route::post('/submit-test-order', [ZeoniqController::class, 'submitTestOrder']);
    });

});

// Replace these lines
Route::middleware('jwt.auth')->group(function () {
    Route::prefix('razorpay')->group(function () {
        // Existing routes
        Route::post('orders', [RazorpayController::class, 'createOrder'])->name('razorpay.orders.create');
        Route::post('payments/verify', [RazorpayController::class, 'verifyPayment'])->name('razorpay.payments.verify');
        // New routes for direct card payment
        Route::post('payments/card', [RazorpayController::class, 'processCardPayment'])->name('razorpay.payments.card');
        Route::post('free-order', [RazorpayController::class, 'createFreeOrder'])->name('razorpay.free-order');
    });
    
    // Add Curlec routes
    Route::prefix('curlec')->group(function () {
        Route::post('payments/status', [CurlecController::class, 'checkPaymentStatus'])->name('curlec.payments.status');
    });
});

// Add Curlec webhook route (no auth required)
Route::post('webhook/curlec', [CurlecController::class, 'webhook'])->name('curlec.webhook');

//fortestin_local_remove_jwt
// Route::middleware('jwt.auth')->group(function () {
    Route::prefix('razorpay_local')->group(function () {
        // Existing routes
        Route::get('orders', [RazorpayController::class, 'createOrder'])->name('razorpay_local.orders.create');
        Route::get('payments/verify', [RazorpayController::class, 'verifyPayment'])->name('razorpay_local.payments.verify');
        
        // New routes for direct card payment
        Route::post('payments/card', [RazorpayController::class, 'processCardPayment'])->name('razorpay_local.payments.card');
    });
// });

Route::get('/health', function() {
    return response('ok');
});
