<?php

namespace App\Http\Controllers\Admin;

use App\Models\ChangesLogTrait;
use App\Models\FilterTrait;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\ProductRequest as StoreRequest;
use App\Http\Requests\ProductRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;

/**
 * Class ProductCrudController
 *
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class VariantCrudController extends CrudController
{
    use FilterTrait;

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\Variant');
        $this->crud->setRoute(config('backpack.base.route_prefix').'/variant');
        $this->crud->setEntityNameStrings('variant', 'variants');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        $this->addCompanyFilter();
        $this->addFilter('ip_sku', 'Ip_sku', true);
        $this->addFilter('ip_description', 'Ip_description');
        $this->addFilter('product_short_name', 'Product short name');
        $this->addDivisionFilter();
        $this->addDepartmentFilter();
        $this->addFilter('class_id', 'Class', true);
        $this->addFilter('vendor_id', 'Vendor', true);
        $this->addFilter('color_id', 'Color', true);
        $this->addFilter('size_id', 'Size', true);
        $this->addFilter('sku', 'SKU');
        $this->addFilter('gtin', 'Gtin');

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();
        // add asterisk for fields that are required in ProductRequest
//        $this->crud->setRequiredFields(StoreRequest::class, 'create');
//        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');
        $this->crud->removeAllButtons();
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
