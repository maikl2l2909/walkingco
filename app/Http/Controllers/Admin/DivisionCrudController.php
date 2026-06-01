<?php

namespace App\Http\Controllers\Admin;

use App\Models\BackpackUser;
use App\Models\ChangesLog;
use App\Models\ChangesLogTrait;
use App\Models\Division;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Product;
use App\Traits\ProductMethods;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\DivisionRequest as StoreRequest;
use App\Http\Requests\DivisionRequest as UpdateRequest;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class DivisionCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class DivisionCrudController extends CrudController
{
    use ChangesLogTrait, GetDirtyFieldsTrait, DeleteOperation {
        destroy as delete;
    }

    private $division;

    public function __construct(Division $division)
    {
        parent::__construct();
        $this->division = $division;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\Division');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/division');
        $this->crud->setEntityNameStrings('division', 'divisions');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();
//        // Columns
//        $this->crud->addColumn(['name' => 'name', 'type' => 'text', 'label' => 'Name']);
//        // Fields
//        $this->crud->addField(['name' => 'name', 'type' => 'text', 'label' => 'Name']);

        // add asterisk for fields that are required in DivisionRequest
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
        $this->saveToChangedField();
        $id = $this->crud->entry->id;
        if ($id) {
            Product::refreshUpdatedAt('divisions', $id);
        }
        return $redirect_location;
    }

    public function edit($id) {

        $this->data['entry']      = $this->crud->getEntry($id);
        $this->data['page']       = 'divisions';
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $this->crud->getUpdateFields($id);
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function editedProductsAmount(Request $request) {
        $division = Division::findOrFail($request->id);
        $editedProductsAmount = 0;

        if($division->division_name !== $request->division_name) {
            $editedProductsAmount += Product::where([
                ['division_id', $division->division_id],
                ['company_id', $division->company_id]])->count();
        }

        return ['count' => $editedProductsAmount,
                'division_id' => $division->division_id,
                'company_id' => $division->company_id,
                'table' => 'divisions'];
    }

    public function update(UpdateRequest $request)
    {
        try {
            $dirtyFields = $this->crud->getDirty(
                $this->crud,
                $request->only('id', 'division_name')
            );

            if ( ! empty($dirtyFields)) {
                Product::refreshUpdatedAt('divisions', $request->id);
            }
            $this->division->updateDivision($request->id, $request->only('division_name', 'division_id', 'company_id'));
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

    public function destroy($id)
    {
        $this->saveToChangedField(Division::find($id));
        return $this->delete($id);
    }
}
