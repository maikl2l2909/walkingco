<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\ChangesLogTrait;
use App\Models\FilterTrait;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Product;
use App\Models\Size;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\SizeRequest as StoreRequest;
use App\Http\Requests\SizeRequest as UpdateRequest;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class SizeCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class SizeCrudController extends CrudController
{
    use FilterTrait, ChangesLogTrait, GetDirtyFieldsTrait, DeleteOperation {
        destroy as delete;
    }

    private $size;

    public function __construct(Size $size)
    {
        parent::__construct();
        $this->size = $size;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\Size');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/size');
        $this->crud->setEntityNameStrings('size', 'sizes');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        $this->addCompanyFilter();
        $this->addFilter('div_id', 'Div', true);
        $this->addFilter('vendor_id', 'Vendor', true);
        $this->addFilter('size_id', 'Size', true);
        $this->addFilter('size_friendly_name', 'Size friendly name');
        $this->addFilter('size_width', 'Size width');
        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in SizeRequest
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
            Product::refreshUpdatedAt('sizes', $id);
            if ($id && !empty($this->crud->entry->size_width)) {
                Command::factory('tags:update '.$id.' Size')->runInBackground();
            }
        }
        return $redirect_location;
    }

    public function edit($id) {

        $this->data['entry']      = $this->crud->getEntry($id);
        $this->data['page']       = 'sizes';
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $this->crud->getUpdateFields($id);
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function editedProductsAmount(Request $request) {
        $size = Size::findOrFail($request->id);
        $editedProductsAmount = 0;

        if($size->size_friendly_name !== $request->size_friendly_name
            || $size->size_width !== $request->size_width
        ) {
            $editedProductsAmount += $this->size->getEditedProductsAmount($size->only('size_id', 'vendor_id', 'div_id', 'company_id'));
        }

        return ['count'      => $editedProductsAmount,
                'size_id'    => $size->size_id,
                'vendor_id'  => $size->vendor_id,
                'div_id'     => $size->div_id,
                'company_id' => $size->company_id,
                'table'      => 'sizes'];
    }

    public function update(UpdateRequest $request)
    {
        try {
            $dirtyFields = $this->crud->getDirty(
                $this->crud,
                $request->only('id', 'size_friendly_name', 'size_width', 'size_id')
            );
            if ( ! empty($dirtyFields)) {
                Product::refreshUpdatedAt('sizes', $request->id);
                if (key_exists('size_width', $dirtyFields)) {
                    Command::factory('tags:update '.$request->id.' Size')->runInBackground();
                }
            }

            $this->size->updateSizeProperty($request->id, $request->only(
                'size_friendly_name',
                'size_width',
                'company_id',
                'div_id',
                'vendor_id',
                'size_id',
                'size_family_id'
                ));
            return response()->json([
                'message' => 'Size updated successfully!',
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
        $this->saveToChangedField(Size::find($id));

        return $this->delete($id);
    }
}
