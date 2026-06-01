<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\ChangesLogTrait;
use App\Models\FilterTrait;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Product;
use App\Models\ShopifyStore;
use App\Models\StoreProduct;
use App\Models\Vendor;
use App\Services\Shopify;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\VendorRequest as StoreRequest;
use App\Http\Requests\VendorRequest as UpdateRequest;
use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class VendorCrudController
 *
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class VendorCrudController extends CrudController
{
    use FilterTrait, ChangesLogTrait, GetDirtyFieldsTrait, DeleteOperation {
        destroy as delete;
    }

    private $Shop;
    private $Vendor;

    public function __construct(ShopifyStore $Shop, Vendor $Vendor)
    {
        parent::__construct();
        $this->Shop = $Shop;
        $this->Vendor = $Vendor;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\Vendor');
        $this->crud->setRoute(config('backpack.base.route_prefix').'/vendor');
        $this->crud->setEntityNameStrings('vendor', 'vendors');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */
        $this->addFilter('vendor_id', 'Vendor', true);
        $this->addFilter('brand_name', 'Brand name');
        $this->addCompanyFilter();

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in VendorRequest
        $this->crud->setRequiredFields(StoreRequest::class, 'create');
        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');

        $this->addGetDirtyMethod();
    }

    public function edit($id)
    {
        $this->crud->hasAccessOrFail('update');
        $this->crud->setOperation('update');
        // get entry ID from Request (makes sure its the last ID for nested resources)
        $id = $this->crud->getCurrentEntryId() ?? $id;
        $stores = $this->Shop->getAllEnabledAsOptions();
        $currentStores = $this->crud->getEntry($id)->stores->map(function ($item
        ) {
            return $item->id;
        })->toArray();
        $stores = array_map(function ($item) use ($currentStores) {
            if (in_array($item['id'], $currentStores)) {
                $item['checked'] = true;
            } else {
                $item['checked'] = false;
            }

            return $item;
        }, $stores);
        // get the info for that entry
        $this->data['entry'] = $this->crud->getEntry($id);
        $this->data['crud'] = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields'] = $this->crud->getUpdateFields($id);
        $this->data['title'] = $this->crud->getTitle() ??
            trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['stores'] = $stores;
        $this->data['id'] = $id;

        return view('els.vendor.edit', $this->data);
    }

    public function productsAmount(Request $request)
    {
        $reqStores = $request->has('stores') ? array_map(function ($item) {
            return (int)$item;
        }, $request->stores) : [];
        $vendor = Vendor::findOrFail($request->id);
        $stores = $vendor->stores;
        $storesIds = $stores->map(function ($item) {
            return $item->id;
        })->toArray();
        $publishedIds = array_diff($reqStores, $storesIds);
        $unpublishedIds = array_diff($storesIds, $reqStores);
        $productsAmount = Product::productsAmountByVendor($vendor);
        $publishedStoreNames = ShopifyStore::getPublishedStoreNames($publishedIds);
        $unpublishedStoreNames = $stores->filter(function ($item) use (
            $unpublishedIds
        ) {
            return in_array($item->id, $unpublishedIds);
        })->map(function ($item) {
            return $item->name;
        })->values()->toArray();
        $result = [
            'productsAmount'        => $productsAmount,
            'publishedStoreNames'   => $publishedStoreNames,
            'unpublishedStoreNames' => $unpublishedStoreNames,
            'vendorName'            => ''
        ];

        if ($vendor->brand_name !== $request->brand_name) {
            $result = array_merge($result,
                [
                    'vendorName' => $vendor->brand_name,
                    'vendorId'   => $request->vendor_id,
                    'companyId' => $vendor->company_id,
                ]
            );
        }

        return response()->json($result);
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
            Command::factory('tags:update '.$id.' Vendor')->runInBackground();
        }

        return $redirect_location;
    }

    public function update(UpdateRequest $request, $id)
    {
        try {
            $this->crud->hasAccessOrFail('update');
            $response = [];

            $reqStores = $request->has('stores') ? array_map(function ($item) {
                return (int)$item;
            }, $request->stores) : [];

            /** @var Vendor $vendor */
            $vendor    = $this->Vendor->updateVendor($id, $request->all());
            $storesIds = $vendor->stores->pluck('id')->toArray();

            $this->updateVendorTags($request->only('id', 'brand_name'));
            $this->unpublishProducts($id, $storesIds, $reqStores);

            $vendor->stores()->detach($vendor->stores()->get());
            $vendor->stores()->attach($request['stores']);

            $response['message'] = 'Vendor updated successfully!';
        } catch (\Exception $e) {
            $response['error'] = 'Vendor was not updated';
        }

        return response()->json($response);
    }

    private function updateVendorTags(array $fields)
    {
        $dirtyFields = $this->crud->getDirty($this->crud, $fields);

        if ( ! empty($dirtyFields)) {
            Command::factory('tags:update '.$fields['id'].' Vendor')
                ->runInBackground();
        }
    }

    private function unpublishProducts($id, array $storesIds, array $reqStores)
    {
        $unpublishedStoreIds = array_diff($storesIds, $reqStores);

        if ( ! empty($unpublishedStoreIds)) {
            Command::factory('products:unpublish '.$id.' '.implode(' ',
                    $unpublishedStoreIds))->runInBackground();
        }
    }

    public function destroy($id)
    {
        $this->saveToChangedField(Vendor::find($id));

        return $this->delete($id);
    }
}
