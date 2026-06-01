<?php

namespace App\Http\Controllers\Admin;

use App\Models\FilterTrait;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ChangedFieldRequest as StoreRequest;
use App\Http\Requests\ChangedFieldRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;

/**
 * Class ChangedFieldCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class ChangesLogCrudController extends CrudController
{
    use FilterTrait;

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\ChangesLog');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/changeslog');
        $this->crud->setEntityNameStrings('changeslog', 'changes_log');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */
        $this->addFilter('table_name', 'Table');
        $this->addFilter('ids', 'ids');
        $this->addDateFilter('changes_log', 'created_at');
        $this->addUsersFilter('changes_log');

        $this->crud->removeAllButtons();

        $this->crud->addClause('select', ['changes_log.*', 'users.name']);
        $this->crud->addClause('leftJoin', 'users', 'changes_log.user_id', 'users.id');

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setColumns(['ids', 'name','table_name', 'created_at']);
        $this->crud->setColumnDetails('name', [
            'type' => 'changed_by',
            'label' => 'Changed by',
        ]);

        $this->crud->orderBy('created_at', 'DESC');

        $this->crud->enableDetailsRow();
        $this->crud->allowAccess('details_row');
//        $this->crud->setFromDb();
        // add asterisk for fields that are required in ChangedFieldRequest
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
