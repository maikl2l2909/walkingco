<?php

namespace App\Http\Controllers\Admin;

use App\Models\ShopifyStore;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ShopifystoreRequest as StoreRequest;
use App\Http\Requests\ShopifystoreRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;
use Illuminate\Support\Facades\Request;
use Prologue\Alerts\Facades\Alert;

/**
 * Class ShopifystoreCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class ShopifystoreCrudController extends CrudController
{
    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\ShopifyStore');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/shopifystore');
        $this->crud->setEntityNameStrings('shopifystore', 'shopifystores');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();
        $this->crud->setColumnDetails('token', [
            'visibleInTable' => false, // no point, since it's a large text
        ]);

        // add asterisk for fields that are required in ShopifystoreRequest
        $this->crud->setRequiredFields(StoreRequest::class, 'create');
        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');
    }

    public function store(StoreRequest $request)
    {
        // your additional operations before save here
        $this->crud->hasAccessOrFail('create');
        $this->crud->setOperation('create');

        // fallback to global request instance
        if (is_null($request)) {
            $request = Request::instance();
        }

        // insert item in the db
        $item = new ShopifyStore();
        $item->name = $request->name;
        $item->domain = $request->domain;
        $item->myshopify_domain = $request->myshopify_domain;
        $item->token = $request->token;
        $item->save();

        $this->data['entry'] = $this->crud->entry = $item;

        // show a success message
        Alert::success(trans('backpack::crud.insert_success'))->flash();

        // save the redirect choice for next time
        $this->setSaveAction();

        $redirect_location =  $this->performSaveAction($item->getKey());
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

    public function getStoresList()
    {
        $stores = ShopifyStore::getAllEnabled()
            ->map(function($item) {
                return [
                    'id'     => $item->id,
                    'name'   => $item->name,
                    'domain' => $item->myshopify_domain,
                ];
            })
            ->toArray();

        return response()->json($stores);
    }
}
