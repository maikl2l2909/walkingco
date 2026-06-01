<?php

namespace App\Http\Controllers\Admin;

use App\Models\ChangesLogTrait;
use App\Models\Department;
use App\Models\FilterTrait;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Product;
use App\Models\Variant;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\DepartmentRequest as StoreRequest;
use App\Http\Requests\DepartmentRequest as UpdateRequest;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class DepartmentCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class DepartmentCrudController extends CrudController
{
    use FilterTrait, ChangesLogTrait, GetDirtyFieldsTrait, DeleteOperation {
        destroy as delete;
    }

    private $department;

    public function __construct(Department $department)
    {
        parent::__construct();
        $this->department = $department;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\Department');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/department');
        $this->crud->setEntityNameStrings('department', 'departments');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */
        $this->addCompanyFilter();
        $this->addDepartmentFilter();
        $this->addDivisionFilter();
        $this->addFilter('department_name', 'Department name');
        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in DepartmentRequest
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
            Product::refreshUpdatedAt('departments', $id);
            Variant::refreshUpdatedAt($id);
        }

        return $redirect_location;
    }

    public function edit($id) {

        $this->data['entry']      = $this->crud->getEntry($id);
        $this->data['page']       = 'departments';
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $this->crud->getUpdateFields($id);
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function editedProductsAmount(Request $request) {
        $department = Department::findOrFail($request->id);
        $editedProductsAmount = 0;

        if($department->department_name !== $request->department_name || $department->ava_tax_code !== $request->ava_tax_code) {
            $editedProductsAmount += Product::where([
                ['department_id', $department->department_id],
                ['division_id', $department->division_id],
                ['company_id', $department->company_id]])->count();
        }

        return ['count' => $editedProductsAmount,
                'department_id' => $department->department_id,
                'division_id'   => $department->division_id,
                'company_id'    => $department->company_id,
                'table'         => 'departments'];
    }

    public function update(UpdateRequest $request)
    {
        // your additional operations before save here
        $dirtyFields = $this->crud->getDirty(
            $this->crud,
            $request->only('id', 'department_name', 'ava_tax_code')
        );


        if ( ! empty($dirtyFields)) {
            Product::refreshUpdatedAt('departments', $request->id);
            Variant::refreshUpdatedAt($request->id);
        }

        try {
            $this->department->updateDepartment($request->id, $request->only('department_name', 'department_id', 'ava_tax_code', 'company_id', 'division_id'));
            return response()->json([
                'message' => 'Department updated successfully!',
            ]);
        }
        catch (\Exception $e) {
            return response()->json([
                'error' => 'Department was not updated',
            ]);
        }
    }

    public function destroy($id)
    {
        $this->saveToChangedField(Department::find($id));
        return $this->delete($id);
    }
}
