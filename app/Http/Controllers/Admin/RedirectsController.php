<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Http\Controllers\Controller;
use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Csv;
use App\Services\Logger\Redirects;
use Illuminate\Http\Request;


/**
 * Class RedirectsController
 * @package App\Http\Controllers\Admin
 */
class RedirectsController extends Controller
{
    /**
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStores()
    {
        return response()->json(ShopifyStore::getAllEnabled());
    }

    /**
     * @param Request $request
     * @param Csv $csv
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadFile(Request $request, Csv $csv, Redirects $logger)
    {
        if ($request->has('redirects') && $request->has('storeId')) {
            $file = $request->file('redirects');
            $store = ShopifyStore::findOrFail($request->get('storeId'));
            $csv->initReader($file->path());
            $csv->read(function ($rows) use ($store, $logger) {
                foreach ($rows->getRecords() as $item) {
                    try{
                        ResolvedRedirect::addUnresolved($item, $store->id);
                    }catch (\Exception $e){
                        $logger->error('Row import redirect url was failed: ' . $e->getMessage());
                    }
                }
            });
            Command::factory('redirects:resolve --domain=' . $store->myshopify_domain)->runInBackground();
        }
        return response()->json([
            'message' => 'The file has been uploaded. Redirects resolution will be started soon.',
        ]);
    }
}