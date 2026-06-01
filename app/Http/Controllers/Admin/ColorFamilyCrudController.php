<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\ChangesLogTrait;
use App\Models\ColorFamily;
use App\Models\FilterTrait;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Product;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ColorFamilyRequest as StoreRequest;
use App\Http\Requests\ColorFamilyRequest as UpdateRequest;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class ColorFamilyCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class ColorFamilyCrudController extends CrudController
{
    use FilterTrait, ChangesLogTrait, GetDirtyFieldsTrait, DeleteOperation {
        destroy as delete;
    }

    private $colorFamily;

    public function __construct(ColorFamily $colorFamily)
    {
        parent::__construct();
        $this->colorFamily = $colorFamily;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\ColorFamily');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/colorfamily');
        $this->crud->setEntityNameStrings('colorfamily', 'color_families');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        $this->addFilter('color_name', 'Color');
        $this->addFilter('color_family_name', 'Color family name');
        $this->addCompanyFilter();

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in ColorFamilyRequest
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
            Command::factory('tags:update '.$id.' ColorFamily')->runInBackground();
        }
        return $redirect_location;
    }

    public function edit($id) {

        $this->data['entry']      = $this->crud->getEntry($id);
        $this->data['page']       = 'color_families';
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $this->crud->getUpdateFields($id);
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function editedProductsAmount(Request $request) {
        $colorFamily = ColorFamily::findOrFail($request->id);
        $editedProductsAmount = 0;

        if($colorFamily->color_family_name !== $request->color_family_name) {
            $editedProductsAmount += $this->colorFamily->getEditedProductsAmount($request->id, $colorFamily->company_id, $colorFamily->color_name);
        }

        return ['count' => $editedProductsAmount,
                'id' => $request->id,
                'company_id' => $colorFamily->company_id,
                'color_name' => $colorFamily->color_name,
                'table' => 'color_families'];
    }

    public function update(UpdateRequest $request)
    {
        try {
            $dirtyFields = $this->crud->getDirty(
                $this->crud,
                $request->only('id', 'color_family_name')
            );

            if ( ! empty($dirtyFields)) {
                Command::factory('tags:update '.$request->id.' ColorFamily')
                    ->runInBackground();
            }

            $this->colorFamily->updateColorFamily($request->only('id', 'color_family_name', 'color_name', 'company_id'));
            return response()->json([
                'message' => 'Color Families updated successfully!',
            ]);
        }
        catch (\Exception $e) {
            return response()->json([
                'error' => 'Color Families was not updated',
            ]);
        }
    }

    public function destroy($id)
    {
        $this->saveToChangedField(ColorFamily::find($id));
        return $this->delete($id);
    }
}
