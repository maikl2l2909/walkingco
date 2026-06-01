<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Command;
use App\Helpers\OS;
use App\Models\ChangesLog;
use App\Models\ShopifyStoreCollection;
use App\Services\Csv;
use App\Services\StoreCollections\ShopifyCollection;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class CollectionsController extends Controller
{
    /**
     * @var Request
     */
    private $request;


    /**
     * CollectionsController constructor.
     *
     * @param Request $request
     */
    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function addProducts($id)
    {
        $ids = $this->updateCollectionProducts($id, 'attach');

        return response()->json([$ids], 200);
    }

    public function removeProducts($id)
    {
        $ids = $this->updateCollectionProducts($id, 'detach');

        return response()->json([$ids], 200);
    }

    private function updateCollectionProducts($collectionId, string $action)
    {
        /** @var ShopifyStoreCollection $collection */
        $collection = ShopifyStoreCollection::find($collectionId);
        $currentIds = $collection->storeProducts()->pluck('store_product_id')->toArray();
        $ids        = $this->request->ids;
        if ( ! empty($ids)) {
            if ($action === 'detach') {
                $ids = array_intersect($ids, $currentIds);
            } else {
                $ids = array_diff($ids, $currentIds);
            }
            $collection->storeProducts()->{$action}($ids);
        }

        return $ids;
    }

    /**
     * @param Csv $csv
     *
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function store(Csv $csv)
    {
        $data = $this->getDataFromRequest($csv);
        /** @var ShopifyStoreCollection $collection */
        $collection = ShopifyStoreCollection::createCollection($data);
        if($collection) {
            ChangesLog::insert([
                'ids' => $collection->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'shopify_store_collections'
            ]);
        }

        return response()->json($collection, 201);
    }


    /**
     * @param Csv $csv
     *
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function update(Csv $csv)
    {
        $data = $this->getDataFromRequest($csv);
        /** @var ShopifyStoreCollection $collection */
        $collection = ShopifyStoreCollection::updateCollection($data);
        if($collection) {
            ChangesLog::insert([
                'ids' => $collection->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'shopify_store_collections'
            ]);
        }

        return response()->json($collection, 200);
    }

    /**
     * @param Csv $csv
     *
     * @return array
     * @throws \League\Csv\Exception
     */
    private function getDataFromRequest(Csv $csv) : array
    {
        $data = $this->parseRequest();

        if ($this->request->has('clsvenstyclrs')) {
            $content = $csv->getContent($this->request->file('clsvenstyclrs'), 'clsvenstyclr');
            $data['clsvenstyclrs'] = collect($content);
        }

        if (key_exists('storeProductsIds', $data)) {
            $this->resort();
            unset($data['storeProductsIds']);
        }

        if ($data['downweight_factor'] === 1) {
            unset($data['downweight_factor']);
        }

        return $data;
    }

    /**
     * @return array
     */
    private function parseRequest() : array
    {
        $formData = $this->request->all();
        $data = json_decode($formData['data'], true);
        $data['query'] = $data['query'] ?? '';

        return $data;
    }

    public function resort()
    {
        $data = $this->parseRequest();
        /** @var ShopifyStoreCollection $collection */
        $collection = ShopifyStoreCollection::query()->findOrFail($data['id']);
        $collection->resortProducts($data['type'], $data['storeProductsIds']);

        return response()->json([], 200);
    }

    public function sync($id)
    {
        $collection = ShopifyStoreCollection::findOrFail($id);
        $command = 'collection:sync --id='.$collection->id.' --push';
        if(!OS::isCommandRunning($command)){
            Command::factory($command)->runInBackground();
            return response()->json([]);
        }else{
            return response()->json(['error' => 'The sync process is already running'], 500);
        }
    }

    /**
     * @param $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function view($id)
    {
        /** @var ShopifyStoreCollection $collection */
        $collection = ShopifyStoreCollection::findOrFail($id);

        return response()->json($collection, 200);
    }

    /**
     * @param                   $id
     * @param ShopifyCollection $shopifyCollection
     *
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function destroy($id, ShopifyCollection $shopifyCollection)
    {
        /** @var ShopifyStoreCollection $collection */
        $collection = ShopifyStoreCollection::findOrFail($id);
        if($collection) {
            ChangesLog::insert([
                'ids' => $collection->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'shopify_store_collections'
            ]);
        }

        $shopifyCollection->delete($collection);
        $collection->delete();

        return response()->json([], 200);
    }
}
