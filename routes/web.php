<?php

use Illuminate\Support\Facades\Route;
use Illuminate\View\Factory;

Route::get('/', function () {
    return redirect('/a');
});
Route::post('a/login', 'Auth\LoginController@twoFactorAuthentication');
Route::get('a/duo-callback', 'Auth\LoginController@duoCallback');
Route::group([
    'prefix' => 'api',
    'middleware' => ['web'],
    'namespace' => 'Api'
], function () {
    Route::get('store-collections', 'CollectionsController@index');
    Route::get('store-collections/{id}', 'CollectionsController@view');
    Route::post('store-collections', 'CollectionsController@store');
    Route::post('store-collections/{id}/sync', 'CollectionsController@sync');
    Route::post('store-collections/products-resort', 'CollectionsController@resort');
    Route::post('store-collections/{id}/update', 'CollectionsController@update');
    Route::post('store-collections/{id}/add', 'CollectionsController@addProducts');
    Route::post('store-collections/{id}/remove', 'CollectionsController@removeProducts');
    Route::get('store-products', 'StoreProductsController@getStoreProducts');
    Route::post('store-products/search', 'StoreProductsController@searchProducts');
    Route::get('warehouses', 'WarehousesController@getAllWarehouses');
});

Route::group([
    'prefix' => 'api',
    'middleware' => ['web'],
    'namespace' => 'Api'
], function () {
    Route::get('subscriptions', 'SubscriptionsController@index');
    Route::get('contracts', 'SubscriptionContractsController@getContracts');
    Route::post('subscriptions/get-selection-options', 'SubscriptionsController@getSelectionOptions');
    Route::get('contract-customers', 'SubscriptionContractsController@getContractCustomers');
    Route::post('contracts/{id}', 'SubscriptionContractsController@onUpdateContract');
    Route::post('contracts/{id}/pause', 'SubscriptionContractsController@onPauseContract');
    Route::post('contracts/{id}/cancel', 'SubscriptionContractsController@onCancelContract');
    Route::post('contracts/{id}/charge', 'SubscriptionContractsController@onChargeContract');
    Route::get('subscriptions/search-products', 'SubscriptionProductsController@searchProducts');
    Route::get('subscriptions/search-collections', 'SubscriptionProductsController@searchCollections');
    Route::post('subscriptions/get-curated-products-data', 'SubscriptionProductsController@getCuratedProductsData');
    Route::post('subscriptions/get-selection-products', 'SubscriptionProductsController@getSelectionProductsData');
    Route::get('subscriptions/{id}', 'SubscriptionsController@view');
    Route::post('subscriptions/save', 'SubscriptionsController@save');
    Route::post('subscriptions/save-image', 'SubscriptionImagesController@saveImage');
    Route::post('subscriptions/delete-image', 'SubscriptionImagesController@deleteImage');
});

Route::get('api/stores/all', 'Admin\ShopifystoreCrudController@getStoresList');
Route::group([
    'namespace' => 'Api',
    'prefix' => 'api',
    'middleware' => [ 'web', backpack_middleware()],
], function () {
    Route::get('customers', 'CustomersController@index');
    Route::post('customers', 'CustomersController@store');
    Route::get('customers/merge/search', 'CustomersController@searchCustomersForMerging');
    Route::post('customers/merge', 'CustomersController@mergeCustomers');
    Route::put('customers/{id}', 'CustomersController@update');
    Route::post('customers/{id}/reward_points_adjust', 'CustomersController@adjustRewardPoints');
    Route::delete('reward_certificates/{id}/cancel', 'CustomersController@cancelRewardCertificates');
    Route::post('reward_certificates/{id}/status', 'CustomersController@updateRewardCertificateStatus');
    Route::post('reward_certificates', 'CustomersController@createRewardCertificate');
    Route::get('customers/{id}', 'CustomersController@show');
    Route::get('offline-stores', 'CustomersController@offlineStores');
    Route::post('redirects', 'RedirectsController@handleRedirect');
    Route::get('templates', 'TemplatesController@index');
    Route::get('templates/{id}', 'TemplatesController@show');
    Route::put('templates/{id}', 'TemplatesController@update');
    Route::post('dropship-orders/import', 'OrdersController@importDropshipOrders');
    Route::get('stores/list', 'StoresController@getStoresList');
    Route::post('customers/subscribers', 'CustomersController@handleSubscribers');
    Route::get('giftcards', 'GiftCardsController@index');
    Route::get('addon-groups', 'AddonsGroupController@index');
    Route::get('addon-groups/{id}/edit', 'AddonsGroupController@edit');
    Route::post('addon-groups', 'AddonsGroupController@store');
    Route::post('addon-groups/items', 'AddonsGroupController@getAddon');
    Route::put('addon-groups/{id}', 'AddonsGroupController@update');
    Route::delete('addon-groups/{id}', 'AddonsGroupController@delete');
    Route::get('reviews', 'ReviewsController@index');
    Route::post('reviews', 'ReviewsController@create');
    Route::get('reviews/storefront', 'ReviewsController@getReviewsForStorefront');
    Route::put('reviews/{id}/inappropriate', 'ReviewsController@reportAsInappropriate');
    Route::get('reviews/{id}', 'ReviewsController@show');
    Route::put('reviews/unflag', 'ReviewsController@unflag');
    Route::put('reviews/publish', 'ReviewsController@publish');
    Route::put('reviews/unpublish', 'ReviewsController@unpublish');
    Route::put('reviews/{id}', 'ReviewsController@update');
    Route::post('reviews/delete', 'ReviewsController@destroy');
    Route::get('reviews/products/{id}/stats', 'ReviewsController@getProductReviewsStats');
});

Route::group([
    'namespace' => 'Admin',
    'prefix' => 'api',
    'middleware' => ['web', backpack_middleware()],
], function () {
    Route::post('products', 'ProductController@productsList');
    Route::get('vendors/status', 'VendorsController@statuses');
    Route::get('settings', 'SettingCrudController@settings');
    Route::post('products/publish', 'ProductController@publish');
    Route::post('products/unpublish', 'ProductController@unpublish');
    Route::get('tags/autocomplete', 'TagController@autocomplete');
    Route::post('inventory-sync/start', 'InventorySyncController@startSync');
    Route::post('inventory-sync/upload', 'InventorySyncController@uploadFile');
    Route::post('calendar-events-list', 'CalendarEventController@calendarEventsList');
    Route::post('calendar-sales', 'CalendarEventController@calendarSales');
    Route::post('calendar-brand-list', 'CalendarEventController@brandList');
    Route::get('calendar-store-list', 'CalendarEventController@storeList');
    Route::put('calendar-events/update-event', 'CalendarEventController@updateEvent');
    Route::post('calendar-events/create-event', 'CalendarEventController@createEvent');
    Route::delete('calendar-events/delete-event/{id}', 'CalendarEventController@deleteEvent');
});

Route::group([
    'namespace' => 'Admin',
    'prefix' => config('backpack.base.route_prefix', 'admin'),
    'middleware' => ['web', backpack_middleware()],
], function () {
    CRUD::resource('user', 'UserCrudController');
});

Route::group([
    'namespace' => '\Backpack\PermissionManager\app\Http\Controllers',
    'prefix' => config('backpack.base.route_prefix', 'admin'),
    'middleware' => ['web', backpack_middleware()],
], function () {
    CRUD::resource('permission', 'PermissionCrudController');
    CRUD::resource('role', 'RoleCrudController');
});

Route::group([
    'prefix' => config('backpack.base.route_prefix', 'admin'),
    'middleware' => ['web', backpack_middleware()],
], function () {
    $spa = function (Factory $view) {
        return $view->make('spa');
    };
    Route::get('customers', $spa);
    Route::get('customers/create', $spa);
    Route::get('customers/merge', $spa);
    Route::get('customers/{id}', $spa);
    Route::get('templates', $spa);
    Route::get('templates/{id}', $spa);
    Route::get('orders/dropship', $spa);
    Route::get('contract-customers', $spa);
    Route::get('contracts', $spa);
    Route::get('subscriptions', $spa);
    Route::get('subscriptions/create', $spa);
    Route::get('subscriptions/{id}', $spa);
    Route::get('reviews', $spa);
    Route::get('reviews/{id}', $spa);
    Route::get('reviews/products/{id}', $spa);
    Route::get('calendar', $spa);
    Route::get('bulk-tag', $spa);
    Route::get('calendar', $spa);
});
