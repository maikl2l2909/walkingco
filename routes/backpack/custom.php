<?php

// --------------------------
// Custom Backpack Routes
// --------------------------
// This route file is loaded automatically by Backpack\Base.
// Routes you generate using Backpack\Generators will be placed here.

Route::delete('collection/{id}', 'App\Http\Controllers\Api\CollectionsController@destroy')
    ->prefix(config('backpack.base.route_prefix', 'admin'))->middleware('web');
Route::group([
    'prefix'     => config('backpack.base.route_prefix', 'admin'),
    'middleware' => ['web', backpack_middleware()],
    'namespace'  => 'App\Http\Controllers\Admin',
], function () { // custom admin routes
    CRUD::resource('division', 'DivisionCrudController');
    CRUD::resource('color', 'ColorCrudController');
    CRUD::resource('department', 'DepartmentCrudController');
    CRUD::resource('productclass', 'ProductClassCrudController');
    CRUD::resource('variant', 'VariantCrudController');
    CRUD::resource('productname', 'ProductNameCrudController');
    CRUD::resource('size', 'SizeCrudController');
    CRUD::resource('vendor', 'VendorCrudController');
    CRUD::resource('image', 'ImageCrudController');
    CRUD::resource('colorfamily', 'ColorFamilyCrudController');
    CRUD::resource('changeslog', 'ChangesLogCrudController');
    CRUD::resource('inventoryquantity', 'InventoryQuantityCrudController');
    CRUD::resource('productdescription', 'ProductDescriptionCrudController');
    CRUD::resource('dropshipinventory', 'DropshipInventoryCrudController');
    CRUD::resource('shopifystore', 'ShopifystoreCrudController');
    CRUD::resource('setting', 'SettingCrudController');
    CRUD::resource('tag', 'TagCrudController');
    CRUD::resource('taggroup', 'TaggroupCrudController');
    CRUD::resource('shipheroitem', 'ShipheroitemCrudController');
    CRUD::resource('shipherosyncbatch', 'ShipherosyncbatchCrudController');
    CRUD::resource('sizefamily', 'SizeFamilyCrudController');
    CRUD::resource('inventorylocationaction', 'InventoryLocationActionCrudController');

    // custom routes
    Route::get('products/{id}/edit', 'ProductController@edit');
    Route::put('products/{id}', 'ProductController@update')->name('update_product');
    Route::post('products/{id}/images/', 'ProductController@storeImage')->name('update_product_images');
    Route::put('products/{id}/images/sort', 'ProductController@updateImagesOrder')->name('update_images_order');
    Route::post('products/{id}/images/delete', 'ProductController@deleteImage')->name('delete_product_images');
    Route::post('products/{id}/variant/', 'ProductController@updateVariant')->name('update_variant');
    Route::delete('products/{id}/variant/{variantId}/delete', 'ProductController@deleteVariant')->name('delete_variant');
    Route::post('vendor/{id}/products', 'VendorCrudController@productsAmount');
    Route::post('color/{id}/products', 'ColorCrudController@editedProductsAmount');
    Route::post('department/{id}/products', 'DepartmentCrudController@editedProductsAmount');
    Route::post('division/{id}/products', 'DivisionCrudController@editedProductsAmount');
    Route::post('productclass/{id}/products', 'ProductClassCrudController@editedProductsAmount');
    Route::post('size/{id}/products', 'SizeCrudController@editedProductsAmount');
    Route::post('sizefamily/{id}/products', 'SizeFamilyCrudController@editedProductsAmount');
    Route::post('colorfamily/{id}/products', 'ColorFamilyCrudController@editedProductsAmount');
    Route::post('tag/{id}/products', 'TagCrudController@editedProductsAmount');
    Route::post('taggroup/{id}/products', 'TaggroupCrudController@editedProductsAmount');

    Route::get('products/affected-products-amount', 'ProductController@getAffectedProductsAmount');
    $spaHandler = function (\Illuminate\View\Factory $view) {
        return $view->make('spa');
    };

    Route::get('upload-redirects', $spaHandler);
    Route::get('products', $spaHandler);
    Route::get('vendors/status', $spaHandler);
    Route::get('subscribers', $spaHandler);
    Route::get('giftcards', $spaHandler);
    Route::get('inventory-sync', $spaHandler);
    Route::get('collection/{id}/edit', $spaHandler);
    CRUD::resource('collection', 'ShopifyStoreCollectionCrudController');
    Route::get('collection/create', $spaHandler);
    Route::get('addons', $spaHandler);
    Route::get('addons/create', $spaHandler);
    Route::get('/addons/{id}/edit', $spaHandler);
}); // this should be the absolute last line of this file