<?php

namespace App\Http\Controllers\Admin;

use App\Models\ChangesLogTrait;
use App\Models\FilterTrait;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Product;
use App\Models\ProductClass;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ProductClassRequest as StoreRequest;
use App\Http\Requests\ProductClassRequest as UpdateRequest;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class ProductClassCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class ProductClassCrudController extends CrudController
{
    use FilterTrait, ChangesLogTrait, GetDirtyFieldsTrait, DeleteOperation {
        destroy as delete;
    }

    private $prodClass;

    public function __construct(ProductClass $prodClass)
    {
        parent::__construct();
        $this->prodClass = $prodClass;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\ProductClass');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/productclass');
        $this->crud->setEntityNameStrings('productclass', 'product_classes');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        $this->addDivisionFilter();
        $this->addDepartmentFilter();
        $this->addFilter('class_id', 'Class_id', true);
        $this->addFilter('class_name', 'Class name');
        $this->addCompanyFilter();
        $this->addGenderFilter();
        $this->addFilter('category_name','Category name');
        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in ProductClassRequest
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
            Product::refreshUpdatedAt('classes', $id);
        }
        return $redirect_location;
    }

    public function edit($id) {

        $this->data['entry']      = $this->crud->getEntry($id);
        $this->data['page']       = 'classes';
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $this->crud->getUpdateFields($id);
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function editedProductsAmount(Request $request) {
        $prodClass = ProductClass::findOrFail($request->id);
        $editedProductsAmount = 0;

        if($prodClass->class_name !== $request->class_name
            || $prodClass->gender !== $request->gender
            || $prodClass->category_name !== $request->category_name
        ) {
            $editedProductsAmount += Product::where([
                ['division_id', $prodClass->division_id],
                ['company_id', $prodClass->company_id],
                ['department_id', $prodClass->department_id],
                ['class_id', $prodClass->class_id]])->count();
        }

        return ['count' => $editedProductsAmount,
                'division_id' => $prodClass->division_id,
                'company_id' => $prodClass->company_id,
                'department_id' => $prodClass->department_id,
                'class_id' => $prodClass->class_id,
                'table' => 'classes'];
    }

    public function update(UpdateRequest $request)
    {
        try {
            $dirtyFields = $this->crud->getDirty(
                $this->crud,
                $request->only('id', 'class_name', 'gender', 'category_name')
            );
            if ( ! empty($dirtyFields)) {
                Product::refreshUpdatedAt('classes', $request->id);
            }

            $this->prodClass->updateProductClass($request->id, $request->only(
                'class_name',
                'gender',
                'category_name',
                'division_id',
                'department_id',
                'class_id',
                'company_id'));
            return response()->json([
                'message' => 'Class updated successfully!',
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
        $this->saveToChangedField(ProductClass::find($id));
        return $this->delete($id);
    }
}
