<?php

namespace App\Http\Controllers\Admin;

use App\Models\FilterTrait;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ShipherosyncbatchRequest as StoreRequest;
use App\Http\Requests\ShipherosyncbatchRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;

/**
 * Class ShipherosyncbatchCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class ShipherosyncbatchCrudController extends CrudController
{
    use FilterTrait;

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\ShipheroSyncBatch');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/shipherosyncbatch');
        $this->crud->setEntityNameStrings('shipherosyncbatch', 'shipherosyncbatches');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        $this->addFilter('warehouse_id', 'Warehouse ID');
        $this->addFilter('sync_id', 'Sync');

        $this->crud->query->orderBy('created_at', 'desc');
        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();
        $this->crud->addColumn([
            'label' => 'Created at',
            'name' => 'created_at',
        ])->afterColumn('message');

        $this->crud->enableDetailsRow();
        $this->crud->allowAccess('details_row');

        // add asterisk for fields that are required in ShipherosyncbatchRequest
        $this->crud->setRequiredFields(StoreRequest::class, 'create');
        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');
        $this->crud->removeAllButtons();
    }


    /**
     * @param $id
     *
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function showDetailsRow($id)
    {
        $this->crud->setOperation('list');

        // get entry ID from Request (makes sure its the last ID for nested resources)
        $id = $this->crud->getCurrentEntryId() ?? $id;

        $this->data['entry'] = $this->crud->getEntry($id);
        $this->data['crud'] = $this->crud;

        // load the view from /resources/views/vendor/backpack/crud/ if it exists, otherwise load the one in the package
        return view('vendor.backpack.crud.file_url_row', $this->data);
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
