<?php

namespace App\Http\Controllers\Admin;

use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ShopifyStoreCollectionRequest as StoreRequest;
use App\Http\Requests\ShopifyStoreCollectionRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;

/**
 * Class ShopifyStoreCollectionCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class ShopifyStoreCollectionCrudController extends CrudController
{
    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\ShopifyStoreCollection');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/collection');
        $this->crud->setEntityNameStrings('collection', 'collections');
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        $this->crud->query->select('shopify_store_collections.*', 'shopify_stores.name')
            ->join('shopify_stores', 'shopify_store_collections.store_id', '=', 'shopify_stores.id');

        $this->crud->addFilter([ // select2 filter
            'name'  => 'name',
            'type'  => 'select2',
            'label' => 'Store name',
        ], function () {
            $stores = \App\Models\ShopifyStore::getAllEnabled()->pluck('name', 'name')->toArray();

            return $stores;
        }, function ($value) {
            $this->crud->addClause('where',  'name', '=', $value);
        });
        //$this->crud->setFromDb();
        $this->crud->addColumn([
            'label'       => "Store Name",
            'name'        => 'name',
            'searchLogic' => function ($query, $column, $searchTerm) {
                $query->orWhere('name', 'like', '%'.$searchTerm.'%');
            },
        ]);
        $this->crud->addColumn([
            'name'  => 'title',
            'label' => 'Collection Name',
        ]);
        $this->crud->addColumn([
            'name'  => 'type',
            'label' => 'Collection Type',
        ]);
        $this->crud->addColumn([
            'name'  => 'sort_order',
            'label' => 'Sorting Method',
        ]);
        $this->crud->addColumn([
            'name'        => 'last_synced_at',
            'label'       => 'Last Synced at',
            'searchLogic' => false,
        ]);
        $this->crud->addColumn([
            'name'        => 'last_failed_at',
            'label'       => 'Last Failed at',
            'searchLogic' => false,
        ]);


        // add asterisk for fields that are required in ShopifyStoreCollectionRequest
        $this->crud->setRequiredFields(StoreRequest::class, 'create');
        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');
    }

    public function store(StoreRequest $request)
    {
        // your additional operations before save here
        $redirect_location = parent::storeCrud($request);
        // your additional operations after save here
        // use $this->data['entry'] or $this->crud->entry
        return $redirect_location;
    }

    public function update(UpdateRequest $request)
    {
        // your additional operations before save here
        $redirect_location = parent::updateCrud($request);
        // your additional operations after save here
        // use $this->data['entry'] or $this->crud->entry
        return $redirect_location;
    }
}
