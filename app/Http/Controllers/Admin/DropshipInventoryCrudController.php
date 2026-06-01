<?php

namespace App\Http\Controllers\Admin;

use App\Models\ChangesLogTrait;
use App\Models\FilterTrait;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\DropshipInventoryRequest as StoreRequest;
use App\Http\Requests\DropshipInventoryRequest as UpdateRequest;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\CrudPanel;

/**
 * Class DropshipInventoryCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class DropshipInventoryCrudController extends CrudController
{
    use FilterTrait, ChangesLogTrait, DeleteOperation {
        destroy as delete;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\DropshipInventory');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/dropshipinventory');
        $this->crud->setEntityNameStrings('dropshipinventory', 'dropship_inventories');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        $this->addFilter('gtin', 'Gtin');
        $this->addFilter('qty', 'Qty');
        $this->addDateFilter('dropship_inventory', 'updated_at');

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in DropshipInventoryRequest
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
        $this->saveToChangedField();
        return $redirect_location;
    }

    public function update(UpdateRequest $request)
    {
        // your additional operations before save here
        $redirect_location = parent::updateCrud($request);
        // your additional operations after save here
        // use $this->data['entry'] or $this->crud->entry
        $this->saveToChangedField();
        return $redirect_location;
    }

    public function destroy($id)
    {
        $this->saveToChangedField(Color::find($id));
        return $this->delete($id);
    }
}
