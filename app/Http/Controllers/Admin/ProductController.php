<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\AddonGroup;
use App\Models\ColorFamily;
use App\Models\Image;
use App\Models\Product;
use App\Models\ProductGender;
use App\Models\Review;
use App\Models\SizeFamily;
use App\Models\Tag;
use App\Models\TagGroup;
use App\Models\Variant;
use App\Models\Size;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Carbon\Carbon;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\ChangesLog;

class ProductController extends CrudController
{
    private $storage;

    /**
     * ProductController constructor.
     *
     * @param Factory $storage
     */
    public function __construct(Factory $storage)
    {
        parent::__construct();
        $this->storage = $storage->disk('s3');
    }

    public function setup()
    {
        $this->crud->setModel('App\Models\Product');
        $this->crud->setRoute(config('backpack.base.route_prefix').'/products');
        $this->crud->setEntityNameStrings('product', 'products');
    }

    public function productsList(Request $request)
    {
        $params = $request->all();
        $products = Product::productList($params);
        $ids = [];
        foreach ($products as $product) {
            $ids[] = $product['id'];
        }

        $variantsData = Product::getVariantsData($ids);
        $lastPushedAtData = Product::getLastPushedAtData($ids);

        foreach ($products as $key => $product) {
            $products[$key]['currentPrice'] = $variantsData[$product['id']]['currentPrice'] ?: NULL;
            $products[$key]['qty'] = $variantsData[$product['id']]['qty'] ?: 0;
            $products[$key]['eligible'] = Product::getProductEligibleStatus($product, $variantsData[$product['id']]['eligibleCount']);
            $products[$key]['onSale'] = strpos($product['tags'], '__onsale_yes') === false ? 'No' : 'Yes';
            $products[$key]['isr'] = isset($variantsData[$product['id']]['isr']) ? $variantsData[$product['id']]['isr'] : NULL;
            $products[$key]['lastPushedAt'] = isset($lastPushedAtData[$product['id']]) ? $lastPushedAtData[$product['id']] : NULL;
        }

        return response()->json($products);
    }

    public function edit($id)
    {
        /** @var Product $product */
        $product    = Product::getProduct($id);
        $variants   = Product::getVariants($id, $product->getCompanyId())->toArray();
        $addonGroups = AddonGroup::all()->pluck('name', 'id')->toArray();
        $genders = ProductGender::getGenderListForForm($product->getCompanyId());
        $stats = Review::getProductReviewsStats($id);
        $addonGroups[0] = 'None';
        ksort($addonGroups);
        $manualTags = $product->getManualTags();
        $mTags = array_values(array_map(function ($tag) {
            return  $tag['tags'];
        }, $manualTags));
        $tags = array_diff(explode(',', $product->getProductTags()), $mTags) ?? [];
        $fields = [
            [
                'name' => 'product_name',
                'label' => 'Title',
                'type' => 'text',
                'value' => $product->product_name ?? '',
            ],
            [
                'name' => 'product_description',
                'label' => 'Description',
                'type' => 'wysiwyg_custom',
                'value' => $product->product_description ?? '',
            ],
            [
                'name' => 'shopify_stores',
                'label' => 'Shopify Stores',
                'type' => 'shopify_stores',
                'value' => $product->getStores(),
            ],
            [
                'name' => 'visibility',
                'label' => 'Active on the store front',
                'type' => 'select_from_array',
                'options' => ['0' => 'No', '1' => 'Yes'],
                'allows_null' => false,
                'default' => $product->active,
            ],
            [
                'name' => 'addon_management',
                'label' => 'Add ons management',
                'type' => 'text_label',
                'value' => '',
            ],
            [
                'name' => 'addons_group_id',
                'label' => 'Select add ons group',
                'type' => 'select_from_array',
                'options' => $addonGroups,
                'default' => $product->getAddonsGroupId(),
            ],
            [
                'name' => 'addon_required',
                'label' => 'Add on required',
                'type' => 'checkbox',
                'default' => $product->isAddonRequired(),
            ],
            [
                'name' => 'size_matched',
                'label' => 'Applicable to all sizes',
                'type' => 'checkbox',
                'default' => $product->isSizeMatched(),
            ],
            [
                'name' => 'addon_discount',
                'label' => 'Add on discount, %',
                'type' => 'number',
                'default' => $product->getAddonDiscount() ? (100 - ($product->getAddonDiscount() * 100)) : 1,
            ],
            [
                'name' => 'product_type',
                'label' => 'Product_type',
                'type' => 'text_label',
                'value' => $product->product_type ?? '',
            ],
            [
                'name' => 'gender',
                'label' => 'Gender',
                'type' => 'select_from_array',
                'options' => $genders,
                'default' => $product->getProductGenderId(),
            ],
            [
                'name' => 'vendor',
                'label' => 'Vendor',
                'type' => 'text_label',
                'value' => $product->vendor ?? '',
            ],
            [
                'name' => 'company_id',
                'label' => 'Company ID',
                'type' => 'text_label',
                'value' => $product->company_id,
            ],
            [
                'name' => 'tags',
                'label' => 'Tags',
                'type' => 'tags',
                'value' => $manualTags,
            ],
            [
                'name' => 'automatic_tags',
                'label' => 'Automatic tags',
                'type' => 'automatic_tags',
                'value' => $tags,
            ],
        ];

        $this->crud->hasAccessOrFail('update');
        $this->crud->setOperation('update');

        // get entry ID from Request (makes sure its the last ID for nested resources)
        $id = $this->crud->getCurrentEntryId() ?? $id;


        // get the info for that entry
        $this->data['entry']      = $product;
        $this->data['variants']   = $variants;
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $fields;
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;
        $this->data['stats']      = $stats;

        return view('els.edit-product', $this->data);
    }

    /*
     * @Override getSaveAction() from SaveActions trait
     */
    public function getSaveAction()
    {
        return [
            'active' => [
                'value' => 'save_and_publish',
                'label' => 'Save and publish'
            ],
            'options' => [
                'save_as_draft' => 'Save as draft'
            ]
        ];
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'product_name' => 'required|string|min:1',
            'product_description' => 'required|string',
            'visibility' => 'required',
            'gender' => 'required',
            'addons_group_id' => 'required',
            'addon_required' => 'required',
            'size_matched' => 'required',
            'addon_discount' => 'numeric',
            'save_action' => 'required',
        ]);

        $product = Product::updateProduct($id, $validatedData);
        Product::setAddonsByClsvensty($product->getClsvensty(), [
            'addons_group_id' => $product->getAddonsGroupId(),
            'addon_required' => $product->isAddonRequired(),
            'size_matched' => $product->isSizeMatched(),
            'addon_discount' => $product->getAddonDiscount()
        ]);

        if ( ! empty($request['removedTags']) || ! empty($request['newTags'])) {
            $product->updateTags($request['removedTags'], $request['newTags']);
        }

        if ($product) {
            ChangesLog::insert([
                'ids' => $id,
                'user_id' => backpack_user()->id,
                'table_name' => 'master_products'
            ]);
            return response()->json([
                'message' => 'Product updated successfully!',
            ]);
        }

        return response()->json([
            'error' => 'Product was not updated.',
        ], 500);
    }

    public function storeImage(Request $request, $id)
    {
        if (!$request->has('files')) {
            return response()->json([
                'error' => 'Images loading was failed.',
            ], 500);
        }

        try {
            $driver = $this->storage->getDriver();
            $image = Image::getImageByProductId($id);
            $imgArr = $image->toArray();
            $files = $request->file('files');
            $imgSrc = [];

            foreach ($files as $index => $file) {
                $path = 'images/'.$image->clsvenstyclr.'/'.$file->getClientOriginalName();

                foreach ($imgArr as $key => $value) {
                    if (strpos($key, 'image') === false) {
                        continue;
                    }

                    if ($path === $value || empty($value)) {
                        $imgArr[$key] = $path;
                        $image->{$key} = $path;
                        break;
                    }
                }

                $imgSrc[] = Image::getBaseUrlS3().$path;
                $driver->put($path, file_get_contents($file), ['visibility' => 'public']);
            }

            $image->save();
            Product::find($id)->update(['images_updated_at' => Carbon::now()]);

            ChangesLog::insert([
                'ids' => $image->clsvenstyclr,
                'user_id' => backpack_user()->id,
                'table_name' => 'images'
            ]);

            return response()->json([
                'message' => 'Image upload successfully!',
                'imgSrc'  => $imgSrc,
            ]);
        } catch (\Exception $exception) {
            Log::error('Image storing to s3 was failed: '.$exception->getMessage());
        }
    }

    public function deleteImage(Request $request, $id)
    {
        $image  = Image::getImageByProductId($id);
        $imgArr = $image->toArray();

        foreach ($imgArr as $key => $value) {
            if (strpos($key, 'image') === false) {
                continue;
            }

            if ( ! empty($value) && strpos($request->imgSrc, trim($value)) !== false) {
                $image->{$key} = '';
                // move all images if first images deleted
                if ($key === 'image_1') {
                    $j = 1;
                    for ($i = 2; $i < 9; $i++) {
                        if ($imgArr['image_'.$i] !== '') {
                            $image->{'image_'.$j} = $imgArr['image_'.$i] ?? '';
                            $image->{'image_'.$i} = '';
                            $j++;
                        }
                        if ($i === 9) {
                            $image->{'image_'.$j} = $imgArr['image_'.$i] ?? '';
                            $image->{'image_9'} = '';
                        }
                    }
                }

                $image->save();

                Product::find($id)->update([
                    'images_updated_at' => (Carbon::now())->toDateTimeString(),
                ]);

                ChangesLog::insert([
                    'ids' => $image->clsvenstyclr,
                    'user_id' => backpack_user()->id,
                    'table_name' => 'images'
                ]);

                if (strpos($value, 'images/') !== false) {
                    try {
                        $this->storage->getDriver()->delete($value);
                    } catch (\Exception $e) {
                        Log::error('Delete img from s3 was failed: '.$e->getMessage());
                    }
                }

                break;
            }
        }

        return response()->json([
            'message' => 'Image deleted successfully!',
        ]);
    }

    public function updateImagesOrder(Request $request, $id)
    {
        try {
            /** @var Product $product */
            $product = Product::query()->findOrFail($id);
            $image = Image::getImageByProductId($id);
            $image->updateOrder($request->get('sortedImages'));
            $product->setImagesUpdatedAt((Carbon::now())->toDateTimeString())->save();

            ChangesLog::insert([
                'ids' => $image->clsvenstyclr,
                'user_id' => backpack_user()->id,
                'table_name' => 'images'
            ]);
            return response()->json([
                'message' => 'New images orders saved',
            ]);
        } catch (\Exception $exception) {
        	return response()->json([
        	    'error' => 'Saving sort order failed',
            ], 400);
        }

    }

    public function updateVariant(Request $request)
    {
        try {
            Variant::updateVariant($request->only('variantId', 'current_price', 'original_price', 'sku'));
            Size::updateSize($request->only('variantId', 'size', 'width'));
        } catch (\Exception $e) {
            Log::error('Variant update was failed: '.$e->getMessage());
            return response()->json(['error' => 'Variant update was failed!'], 500);
        }

        return response()->json('Variant updated successfully!');
    }

    public function deleteVariant($id, $variantId)
    {
        Size::deleteByVariantId($variantId);
        Variant::destroy($variantId);

        return response()->json([
            'message' => 'Variant deleted successfully!',
        ]);
    }

    public function syncProducts(Request $request)
    {
        if ( ! empty($request->ids)) {
            Command::factory('products:sync ' . implode(' ', $request->ids))->runInBackground();
        }
    }

    public function publish(Request $request)
    {
//        if ( ! empty($request->ids)) {
//            Command::factory('products:publish --ids=' . explode(' ', $request->ids))->runInBackground();
//        }
    }

    public function unpublish(Request $request)
    {
//        if ( ! empty($request->ids)) {
//            Command::factory('products:unpublish')->runInBackground();
//        }
    }

    public function getAffectedProductsAmount(Request $request)
    {
        $amount = 0;
        switch ($request->mappingTable) {
            case 'tag_groups':
                $amount = TagGroup::getAffectedProductsAmount($request->id);
                break;
            case 'tags':
                $amount = Tag::getAffectedProductsAmount($request->id);
                break;
            case 'color_families':
                $amount = ColorFamily::getAffectedProductsAmount($request->id);
                break;
            case 'size_families':
                $amount = SizeFamily::getAffectedProductsAmount($request->id);
                break;
            case 'sizes':
                $amount = Size::getAffectedProductsAmount($request->id);
                break;
        }

        return response()->json([
            'amount' => $amount
        ]);
    }
}
