<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\ChangesLogTrait;
use App\Models\Color;
use App\Models\FilterTrait;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Product;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ColorRequest as StoreRequest;
use App\Http\Requests\ColorRequest as UpdateRequest;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class ColorCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class ColorCrudController extends CrudController
{
    use FilterTrait, ChangesLogTrait, GetDirtyFieldsTrait, DeleteOperation {
        destroy as delete;
    }

    private $color;

    public function __construct(Color $color)
    {
        parent::__construct();
        $this->color = $color;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\Color');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/color');
        $this->crud->setEntityNameStrings('color', 'colors');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */
        $this->addCompanyFilter();
        $this->addFilter('clsvenstyclr', 'Clsvenstyclr', true);
        $this->addFilter('color_name', 'Color');
        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in ColorRequest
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
        return $redirect_location;
    }

    public function edit($id) {

        $this->data['entry']      = $this->crud->getEntry($id);
        $this->data['page']       = 'colors';
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $this->crud->getUpdateFields($id);
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function update(UpdateRequest $request)
    {
        $dirtyFields = $this->crud->getDirty(
            $this->crud,
            $request->only('id', 'color_name')
        );

        if ( ! empty($dirtyFields)) {
            Product::refreshUpdatedAt('colors', $request->id);
        }

        try{
            $this->color->updateColor($request->id, $request->only('clsvenstyclr', 'color_name', 'company_id'));
            return response()->json([
                'message' => 'Color updated successfully!',
            ]);
        }
        catch (\Exception $e) {
            return response()->json([
                'error' => 'Color was not updated',
            ]);
        }
    }

    public function editedProductsAmount(Request $request) {
        $color = Color::findOrFail($request->id);
        $editedProductsAmount = 0;

        if($color->color_name !== $request->color_name) {
            $editedProductsAmount += Product::where([
                ['clsvenstyclr', $color->clsvenstyclr],
                ['company_id', $color->company_id]])->count();
        }

        return ['count' => $editedProductsAmount, 'clsvenstyclr' => $color->clsvenstyclr, 'company_id' => $color->company_id, 'table' => 'colors'];
    }

    public function destroy($id)
    {
        $this->saveToChangedField(Color::find($id));
        return $this->delete($id);
    }
}
