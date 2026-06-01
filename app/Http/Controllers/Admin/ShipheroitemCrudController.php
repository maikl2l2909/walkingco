<?php

namespace App\Http\Controllers\Admin;

use App\Models\FilterTrait;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ShipheroitemRequest as StoreRequest;
use App\Http\Requests\ShipheroitemRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;

/**
 * Class ShipheroitemCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class ShipheroitemCrudController extends CrudController
{
    use FilterTrait;

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\Shipheroitem');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/shipheroitem');
        $this->crud->setEntityNameStrings('shipheroitem', 'shipheroitems');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        $this->addFilter('sku', 'SKU');
        $this->addDateFilter('shiphero_items', 'created_at');
        $this->crud->query->orderBy('created_at', 'desc');
        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in ShipheroitemRequest
        $this->crud->setRequiredFields(StoreRequest::class, 'create');
        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');
        $this->crud->removeAllButtons();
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
