<?php

use App\Http\Controllers\LocationController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/* dashboard routes */
Route::get('/', function () {
    return '';
});

/* dashboard */
Route::get('/dashboard', [
    'uses' => '\App\Http\Controllers\AdminDashboardController@index',
    'as' => 'admin.dashboard',
]);
/* dashboard */

/* users */
Route::get('/users/draw',
    ['as' => 'admin.users.draw',
        'uses' => '\App\Http\Controllers\UserController@draw']
);

Route::resource('/users', 'UserController', [
    'as' => 'admin'
]);

Route::delete('/users/{id}/delete',
    ['as' => 'admin.users.delete',
        'uses' => '\App\Http\Controllers\UserController@destroy']
);

Route::post('/users/{id}/active',
    ['as' => 'admin.users.active',
        'uses' => '\App\Http\Controllers\UserController@isActive']
);
/* users */

/* roles */
Route::resource('/roles', 'RoleController', [
    'as' => 'admin'
]);

Route::delete('/roles/{id}/delete',
    ['as' => 'admin.roles.delete',
        'uses' => '\App\Http\Controllers\RoleController@destroy']
);
/* roles */

/* permissions */
Route::resource('/permissions', 'PermissionController', [
    'as' => 'admin'
]);

Route::delete('/permissions/{id}/delete',
    ['as' => 'admin.permissions.delete',
        'uses' => '\App\Http\Controllers\PermissionController@destroy']
);
/* permissions */

/* permission groups */
Route::resource('/permission_groups', 'PermissionGroupController', [
    'as' => 'admin'
]);

Route::delete('/permission_groups/{id}/delete',
    ['as' => 'admin.permission_groups.delete',
        'uses' => '\App\Http\Controllers\PermissionGroupController@destroy']
);
/* permission groups */

/* system settings */
Route::resource('/system_settings', 'SystemSettingController', [
    'as' => 'admin',
]);

Route::delete('/system_settings/{id}/delete',
    ['as' => 'admin.system_settings.delete',
        'uses' => '\App\Http\Controllers\SystemSettingController@destroy']
);

/* system settings */


/* discounts */
Route::resource('/discounts', 'DiscountController', [
    'as' => 'admin'
]);

Route::delete('/discounts/{id}/delete',
    ['as' => 'admin.discounts.delete',
        'uses' => '\App\Http\Controllers\DiscountController@destroy']
);
/* discounts */

/* currencies */
Route::resource('/currencies', 'CurrencyController', [
    'as' => 'admin'
]);

Route::delete('/currencies/{id}/delete',
    ['as' => 'admin.currencies.delete',
        'uses' => '\App\Http\Controllers\CurrencyController@destroy']
);
/* currencies */

/* locations */
Route::resource('/locations', 'LocationController', [
    'as' => 'admin'
]);

Route::delete('/locations/{id}/delete',
    ['as' => 'admin.locations.delete',
        'uses' => '\App\Http\Controllers\LocationController@destroy']
);

Route::get('/locations-api/sync',
    ['as' => 'admin.locations.sync',
        'uses' => '\App\Http\Controllers\LocationController@sync']
);

Route::get('/locations/{id}/sync',
    ['as' => 'admin.locations.sync_loc',
        'uses' => '\App\Http\Controllers\LocationController@syncLocationById']
);

Route::get('/locations/{id}/servicehrs',
    ['as' => 'admin.locations.servicehrs',
        'uses' => '\App\Http\Controllers\LocationController@service_hours']
);
Route::post('/locations/{location_id}/updateservicehrs',
    ['as' => 'admin.locations.updateservicehrs',
        'uses' => '\App\Http\Controllers\LocationController@update_servicehrs']
);

Route::get('locations-api/sync-menu', [LocationController::class, 'syncMenu'])->name('admin.locations.sync-menu');

Route::get('/locations-api/queue-status',
    ['as' => 'admin.locations.queue-status',
        'uses' => '\App\Http\Controllers\LocationController@checkQueueStatus']
);
/* locations */

/* room service */
Route::get('/locations/{id}/room-service',
    ['as' => 'admin.locations.room-service.show',
     'uses' => '\App\Http\Controllers\LocationRoomServiceController@show']);

Route::post('/locations/{id}/room-service',
    ['as' => 'admin.locations.room-service.update',
     'uses' => '\App\Http\Controllers\LocationRoomServiceController@update']);

Route::post('/locations/{id}/room-service/spots',
    ['as' => 'admin.locations.room-service.spots.store',
     'uses' => '\App\Http\Controllers\LocationRoomServiceController@storeSpot']);

Route::put('/locations/{id}/room-service/spots/{spotId}',
    ['as' => 'admin.locations.room-service.spots.update',
     'uses' => '\App\Http\Controllers\LocationRoomServiceController@updateSpot']);

Route::delete('/locations/{id}/room-service/spots/{spotId}',
    ['as' => 'admin.locations.room-service.spots.destroy',
     'uses' => '\App\Http\Controllers\LocationRoomServiceController@destroySpot']);

Route::post('/locations/{id}/room-service/spots/reorder',
    ['as' => 'admin.locations.room-service.spots.reorder',
     'uses' => '\App\Http\Controllers\LocationRoomServiceController@reorderSpots']);
/* end room service */

/* customers */
Route::resource('/customers', 'CustomerController', [
    'as' => 'admin'
]);

Route::delete('/customers/{id}/delete',
    ['as' => 'admin.customers.delete',
        'uses' => '\App\Http\Controllers\CustomerController@destroy']
);

Route::get('/customer-dob-export/{date_of_birth}', [CustomerController::class, 'exportBirthday'])->name('customers.exportdob');
    
/* customers */

/* pos_devices */
Route::resource('/pos_devices', 'POSDeviceController', [
    'as' => 'admin'
]);

Route::delete('/pos_devices/{id}/delete',
    ['as' => 'admin.pos_devices.delete',
        'uses' => '\App\Http\Controllers\POSDeviceController@destroy']
);
/* pos_devices */

/* productitems */
Route::resource('/productitems', 'ProductItemController', [
    'as' => 'admin'
]);

Route::delete('/productitems/{id}/delete',
    ['as' => 'admin.productitems.delete',
        'uses' => '\App\Http\Controllers\ProductItemController@destroy']
);
/* productitems */

/* menu_sets */
Route::resource('/menu_sets', 'MenuSetController', [
    'as' => 'admin'
]);

Route::delete('/menu_sets/{id}/delete',
    ['as' => 'admin.menu_sets.delete',
        'uses' => '\App\Http\Controllers\MenuSetController@destroy']
);
/* menu_sets */

/* menu_items */
Route::resource('/menu_items', 'MenuItemController', [
    'as' => 'admin'
]);

Route::delete('/menu_items/{id}/delete',
    ['as' => 'admin.menu_items.delete',
        'uses' => '\App\Http\Controllers\MenuItemController@destroy']
);
/* menu_items */

/* menu_categories */
Route::resource('/menu_categories', 'MenuCategoryController', [
    'as' => 'admin'
]);

Route::delete('/menu_categories/{id}/delete',
    ['as' => 'admin.menu_categories.delete',
        'uses' => '\App\Http\Controllers\MenuCategoryController@destroy']
);
/* menu_categories */

/* modifier_groups */
Route::resource('/modifier_groups', 'ModifierGroupController', [
    'as' => 'admin'
]);

Route::delete('/modifier_groups/{id}/delete',
    ['as' => 'admin.modifier_groups.delete',
        'uses' => '\App\Http\Controllers\ModifierGroupController@destroy']
);
/* modifier_groups */

/* modifiers */
Route::resource('/modifiers', 'ModifierController', [
    'as' => 'admin'
]);

Route::delete('/modifiers/{id}/delete',
    ['as' => 'admin.modifiers.delete',
        'uses' => '\App\Http\Controllers\ModifierController@destroy']
);
/* modifiers */

/* sub_modifier_groups */
Route::resource('/sub_modifier_groups', 'SubModifierGroupController', [
    'as' => 'admin'
]);

Route::delete('/sub_modifier_groups/{id}/delete',
    ['as' => 'admin.sub_modifier_groups.delete',
        'uses' => '\App\Http\Controllers\SubModifierGroupController@destroy']
);
/* sub_modifier_groups */

/* sub_modifiers */
Route::resource('/sub_modifiers', 'SubModifierController', [
    'as' => 'admin'
]);

Route::delete('/sub_modifiers/{id}/delete',
    ['as' => 'admin.sub_modifiers.delete',
        'uses' => '\App\Http\Controllers\SubModifierController@destroy']
);
/* sub_modifiers */

/* uoms */
Route::resource('/uoms', 'UOMController', [
    'as' => 'admin'
]);

Route::delete('/uoms/{id}/delete',
    ['as' => 'admin.uoms.delete',
        'uses' => '\App\Http\Controllers\UOMController@destroy']
);
/* uoms */

/* bannerimages */
Route::resource('/bannerimages', 'BannerImageController', [
    'as' => 'admin'
]);

Route::delete('/bannerimages/{id}/delete',
    ['as' => 'admin.bannerimages.delete',
        'uses' => '\App\Http\Controllers\BannerImageController@destroy']
);

Route::post('/bannerimages/reorder',
    ['as' => 'admin.bannerimages.reorder',
        'uses' => '\App\Http\Controllers\BannerImageController@reorder']
);
/* bannerimages */


Route::get('logs', [\Rap2hpoutre\LaravelLogViewer\LogViewerController::class, 'index']);

Route::get('/dev',
    ['as' => 'admin.dev.view',
        'uses' => '\App\Http\Controllers\ZeoniqController@dev']
);
/* transactions/orders */
Route::resource('/transactions', 'TransactionController', [
    'as' => 'admin'
]);

Route::get('/orders/export', [TransactionController::class, 'exportOrdersCsv'])
    ->name('transactions.export');

Route::get('/orders/exportOld', [TransactionController::class, 'exportOldOrdersCsv'])
    ->name('transactions.exportOld');

/* transactions/orders */

/* z_voucher_types */
Route::get('/z_voucher_types', [
    'as' => 'admin.z_voucher_types.index',
    'uses' => '\App\Http\Controllers\ZeoniqVouchersController@voucherTypesIndex'
]);

Route::get('/z_voucher_types/sync', [
    'as' => 'admin.z_voucher_types.sync',
    'uses' => '\App\Http\Controllers\ZeoniqVouchersController@syncVoucherTypes'
]);
/* z_voucher_types */

/* z_vouchers */
Route::get('/z_vouchers', [
    'as' => 'admin.z_vouchers.index',
    'uses' => '\App\Http\Controllers\ZeoniqVouchersController@vouchersIndex'
]);

Route::get('/z_vouchers/sync', [
    'as' => 'admin.z_vouchers.sync',
    'uses' => '\App\Http\Controllers\ZeoniqVouchersController@syncVouchers'
]);
/* z_vouchers */

/* zq_vouchers */
Route::prefix('zq_vouchers')->group(function () {
    Route::get('/', [
        'as' => 'admin.zq_vouchers.index',
        'uses' => '\App\Http\Controllers\ZeoniqVouchersController@zqvouchersIndex'
    ]);

    Route::get('/sync', [
        'as' => 'admin.zq_vouchers.sync',
        'uses' => '\App\Http\Controllers\ZeoniqVouchersController@zqsyncVouchers'
    ]);

    Route::get('/{voucher}/edit', [
        'as' => 'admin.zq_vouchers.edit',
        'uses' => '\App\Http\Controllers\ZeoniqVouchersController@zqeditVoucher'
    ]);

    Route::put('/{voucher}', [
        'as' => 'admin.zq_vouchers.update',
        'uses' => '\App\Http\Controllers\ZeoniqVouchersController@zqupdateVoucher'
    ]);

    Route::get('/{voucher}/stats', [
        'as' => 'admin.zq_vouchers.stats',
        'uses' => '\App\Http\Controllers\ZeoniqVouchersController@zqgetRedemptionStats'
    ]);

    Route::get('/create', [
        'as' => 'admin.zq_vouchers.create',
        'uses' => '\App\Http\Controllers\ZeoniqVouchersController@createRules'
    ]);

    Route::post('/', [
        'as' => 'admin.zq_vouchers.store',
        'uses' => '\App\Http\Controllers\ZeoniqVouchersController@storeRules'
    ]);

    Route::delete('/{voucher}', [
        'as' => 'admin.zq_vouchers.destroy',
        'uses' => '\App\Http\Controllers\ZeoniqVouchersController@zqdestroy'
    ]);
});
/* zq_vouchers */

// Z Discounts routes
Route::get('z_discounts', '\App\Http\Controllers\ZeoniqVouchersController@ZDiscountsIndex')->name('admin.z_discounts.index');
Route::get('z_discounts/sync', '\App\Http\Controllers\ZeoniqVouchersController@ZDiscountsSync')->name('admin.z_discounts.sync');

Route::get('/zq_vouchers/details/{voucherNo}', [
    'as' => 'admin.zq_vouchers.details',
    'uses' => '\App\Http\Controllers\ZeoniqVouchersController@getVoucherDetails'
]);

// Dynamic location sync route
// Dynamic location sync route with optional reset
Route::get('/direct-sync-loc/{location_code}/{reset?}', function($location_code, $reset = null) {
    try {
        $command = 'zeoniq:sync-menu';
        $params = ['location_code' => $location_code];
        
        if ($reset === 'reset') {
            $params['--reset'] = true;
        }
        
        Artisan::call($command, $params);
        
        return response()->json([
            'status' => 'success',
            'message' => "Location {$location_code} menu synced successfully!" . 
                        ($reset === 'reset' ? ' (with complete reset)' : '')
        ]);
    } catch (\Exception $e) {
        Log::error("Direct sync failed for location", [
            'location_code' => $location_code,
            'reset' => $reset,
            'error' => $e->getMessage()
        ]);
        
        return response()->json([
            'status' => 'error',
            'message' => "Failed to sync {$location_code}: " . $e->getMessage()
        ], 500);
    }
})->name('admin.sync.location.direct');

/* advocadovouchers */

Route::get('/advocadovouchers/sync',
    ['as' => 'admin.advocadovouchers.sync',
        'uses' => '\App\Http\Controllers\AdvocadoVouchersController@sync']
);

Route::resource('/advocadovouchers', 'AdvocadoVouchersController', [
    'as' => 'admin'
]);

Route::delete('/advocadovouchers/{id}/delete',
    ['as' => 'admin.advocadovouchers.delete',
        'uses' => '\App\Http\Controllers\AdvocadoVouchersController@destroy']
);

// ZDiscount mapping route
Route::post('/advocadovouchers/map-zdiscount',
    ['as' => 'admin.advocadovouchers.map-zdiscount',
        'uses' => '\App\Http\Controllers\AdvocadoVouchersController@mapZDiscount']
);

// ZDiscount search route for select2
Route::get('/zdiscounts/search',
    ['as' => 'admin.zdiscounts.search',
        'uses' => '\App\Http\Controllers\ZDiscountsController@search']
);
/* advocadovouchers */