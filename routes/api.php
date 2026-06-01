<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::namespace('Admin')->group(function () {
    Route::post('products', 'ProductController@productsList');
    Route::get('settings', 'SettingCrudController@settings');
    Route::post('products/publish', 'ProductController@publish');
    Route::post('products/unpublish', 'ProductController@unpublish');
    Route::get('tags/autocomplete', 'TagController@autocomplete');
    Route::post('tags/products', 'TagController@getProducts');
    Route::post('tags/filter', 'TagController@getFilter');
    Route::post('tags/delete-tag', 'TagController@deleteTag');
    Route::post('tags/add-tag', 'TagController@addTag');
    Route::post('tags/create-tag', 'TagController@createTag');
    Route::post('tags/create-tag-group', 'TagController@createTagGroup');
    Route::get('tags/index', 'TagController@index');
    Route::post('inventory-sync/start', 'InventorySyncController@startSync');
    Route::post('inventory-sync/upload', 'InventorySyncController@uploadFile');
    Route::post('dropship-inventory-sync/upload', 'InventorySyncController@dropshipUploadFile');
    Route::post('redirects/upload', 'RedirectsController@uploadFile');
    Route::get('stores', 'RedirectsController@getStores');
    Route::get('stores-enabled', 'ShopifyStoresController@getWithPublicTokens');
});

Route::namespace('Api')->group(function() {
    Route::post('redirects', 'RedirectsController@handleRedirect');
    Route::post('collections/products', 'CollectionsController@filterProducts');
    Route::get('autocomplete', 'AutocompleteController@index');
    Route::post('variants/info', 'VariantsController@variantsInfo');
    Route::post('variants/names', 'VariantsController@variantsNames');
    Route::get('bundles', 'ProductBundlesController@index');
    Route::post('subscriptions/get-product', 'SubscriptionsApiController@getProduct');
});

