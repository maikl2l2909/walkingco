<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Http\Controllers\Controller;
use App\Models\DropshipInventory;
use App\Models\InventoryQuantity;
use App\Models\ShopifyStore;
use App\Services\Csv;
use Carbon\Carbon;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use League\Csv\Reader;

class InventorySyncController extends Controller
{
    /**
     * @var Request
     */
    private $request;
    /**
     * @var Repository
     */
    private $config;


    /**
     * InventorySyncController constructor.
     *
     * @param Request    $request
     * @param Repository $config
     */
    public function __construct(Request $request, Repository $config)
    {
        $this->request = $request;
        $this->config = $config;
    }

    public function index()
    {
        return view('inventories.inventory-sync');
    }

    public function startSync()
    {
        try{
            if(empty($this->request->get('startSync')))
                throw new \Exception('Invalid sync request');

            $allowedTimeDiff = $this->config->get('app.allowed_time_diff_inventory_sync');
            if (!InventoryQuantity::isUpdatedAfter($allowedTimeDiff) ||
                !DropshipInventory::isUpdatedAfter($allowedTimeDiff)
            )
                throw new \Exception('You are trying to push outdated inventory levels. Please contact the developers');

            $output = [];
            exec('ps aux | grep inventory-levels:push', $output);
            $isSyncStarted = false;
            foreach ($output as $command) {
                if (strpos($command, 'artisan inventory-levels:push') !== false) {
                    $isSyncStarted = true;
                    break;
                }
            }

            if ( ! $isSyncStarted) {
                $stores  = ShopifyStore::getAll();
                $threads = $this->config->get('app.inventory_levels_push_threads') ?? 1;
                foreach ($stores as $store) {
                    for ($i = 1; $i <= $threads; $i++) {
                        Command::factory("inventory-levels:push --domain={$store->myshopify_domain} --api-number={$i} --threads-number={$threads} --thread={$i}")
                            ->runInBackground();
                    }
                }
            }

            return response()->json([
                'status'      => 'Sync process is started',
                'syncStarted' => true,
            ], 200);
        }catch (\Exception $e){
            return response()->json([
                'status'      => 'Something went wrong: '.$e->getMessage(),
                'syncStarted' => false,
            ], 500);
        }
    }

    public function uploadFile(FilesystemManager $filesystem)
    {
        if ($this->request->has('product_table')) {
            $file      = $this->request->file('product_table');
            $extension = $file->getClientOriginalExtension();
            $fileName  = $file->getClientOriginalName();
            if ($fileName === 'product_table.csv' && $extension === 'csv') {
                $filesystem->disk('upload')->put($fileName, file_get_contents($file));
                Artisan::call('inventory:import', [
                    '--file' => $fileName,
                ]);
                Command::factory("products-availability:update")->runInBackground();
            } else {
                return response()->json([
                    'message' => 'The wrong file was uploaded. The filename should be: product_table.csv',
                ], 500);
            }
        }

        return response()->json([
            'message' => 'Inventory quantity was updated',
        ], 200);
    }

    public function dropshipUploadFile(Csv $csv, FilesystemManager $filesystem)
    {
        if ($this->request->has('dropship_inv')) {
            try {
                $files = $this->request->allFiles();
                $file = array_pop($files);
                $fileName = $file->getClientOriginalName();
                $csv->initReader($file);
                $header = $csv->getHeader();

                if ($header[0] !== 'gtin' && $header[1] !== 'qty') {
                    throw new \Exception('The file has invalid columns structure. Must be: column 1 = gtin, column 2 = qty');
                }

                $filesystem->disk('dropship_inventory')->put($fileName, file_get_contents($file));
                Artisan::call('dropship-inventory:import', [
                    '--file' => $fileName
                ]);
            }catch (\Exception $exception) {
                return response()->json([
                    'message' => $exception->getMessage()
                ], 500);
            }
        }

        return response()->json([
            'message' => 'Dropship inventory has been updated. Shiphero and Shopify push processes are running in a background.'
        ]);
    }

    /**
     * @throws \Exception
     */
    private function syncInventoryLevels()
    {
        $allowedTimeDiff = config('app.allowed_time_diff_inventory_sync');
        $threads = config('app.inventory_levels_push_threads');

        if (! InventoryQuantity::isUpdatedAfter($allowedTimeDiff) ||
            ! DropshipInventory::isUpdatedAfter($allowedTimeDiff)) {
            throw new \Exception('The primary inventory quantities were not updated for last $allowedTimeDiff hours. Please upload a file for the primary warehouse.');
        }

        $stores = ShopifyStore::getStoresWithDropshipWarehouse();
        foreach ($stores as $store) {
            for ($i = 1; $i <= $threads; $i++) {
                Command::factory("inventory-levels:push --domain={$store->myshopify_domain} --api-number={$i} --threads-number={$threads} --thread={$i}")
                    ->runInBackground();
            }
        }
    }
}
