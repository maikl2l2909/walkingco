<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Product;
use App\Models\SizeFamily;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\SizeFamilyRequest as StoreRequest;
use App\Http\Requests\SizeFamilyRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class SizeFamilyCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class SizeFamilyCrudController extends CrudController
{
    use GetDirtyFieldsTrait;

    private $sizeFamily;

    public function __construct(SizeFamily $sizeFamily)
    {
        parent::__construct();
        $this->sizeFamily = $sizeFamily;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\SizeFamily');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/sizefamily');
        $this->crud->setEntityNameStrings('sizefamily', 'size_families');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in SizeFamilyRequest
        $this->crud->setRequiredFields(StoreRequest::class, 'create');
        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');
        $this->addGetDirtyMethod();
    }

    public function store(StoreRequest $request)
    {
        // your additional operations before save here
        $redirect_location = parent::storeCrud($request);
        // your additional operations after save here
        // use $this->data['entry'] or $this->crud->entry
        return $redirect_location;
    }

    public function edit($id) {

        $this->data['entry']      = $this->crud->getEntry($id);
        $this->data['page']       = 'size_families';
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $this->crud->getUpdateFields($id);
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function editedProductsAmount(Request $request) {
        $family = SizeFamily::findOrFail($request->id);
        $editedProductsAmount = 0;

        if($family->name !== $request->name) {
            $editedProductsAmount += $this->sizeFamily->getEditedProductsAmount($request->id, $request->company_id);
        }

        return ['count' => $editedProductsAmount, 'id' => $request->id, 'company_id' => $family->company_id, 'table' => 'size_families'];
    }

    public function update(UpdateRequest $request)
    {
        try {
            $dirtyFields = $this->crud->getDirty(
                $this->crud,
                $request->only('id', 'name')
            );
            if ( ! empty($dirtyFields)) {
                Command::factory('tags:update '.$request->id.' SizeFamily')->runInBackground();
            }

            $this->sizeFamily->updateSizeFamily($request->id, $request->name, $request->company_id);
            return response()->json([
                'message' => 'Division updated successfully!',
            ]);
        }
        catch (\Exception $e) {
            return response()->json([
                'error' => 'Division was not updated',
            ]);
        }


    }
}
