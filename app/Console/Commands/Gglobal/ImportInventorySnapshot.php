<?php

namespace App\Console\Commands\Gglobal;

use App\Models\Gglobal\GgWarehouseInventory;
use App\Models\InventoryQuantity;
use App\Models\Warehouse\Warehouse;
use App\Models\Warehouse\WarehouseSnapshot;
use App\Models\WarehouseInventory;
use App\Repositories\Warehouse\WarehouseRepository;
use App\Services\Logger\Gglobal;
use Exception;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ImportInventorySnapshot extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gglobal:import-inventory-snapshot {--date=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import inventory snapshot from Gglobal Logistics';

    /**
     * @var Repository
     */
    private $config;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(
        WarehouseRepository $warehouseRepository,
        Repository $config,
        Gglobal $log
    ) {
        $this->config = $config;
        $warehouses = $warehouseRepository->getAll();

        /** @var Warehouse $warehouse */
        foreach ($warehouses as $warehouse) {
            try {
                $files = $this->getFiles($warehouse->getName(), $this->option('date'));
                if(!empty($files)) {
                    foreach ($files as $file) {
                        /** @var WarehouseSnapshot $warehouseSnapshot */
                        $warehouseSnapshot = WarehouseSnapshot::getByWarehouseIdAndFile($warehouse->getId(), $file);

                        if (empty($warehouseSnapshot)) {
                            /** @var WarehouseSnapshot $warehouseSnapshot */
                            $warehouseSnapshot = WarehouseSnapshot::query()->create([
                                'warehouse_id' => $warehouse->getId(),
                                'file' => $file,
                                'status' => WarehouseSnapshot::PENDING_STATUS,
                                'created_at' => Carbon::now(),
                            ]);
                        }
                        if($warehouseSnapshot->getStatus() == WarehouseSnapshot::PENDING_STATUS){
                            $this->inventoryImport($warehouse, $warehouseSnapshot);
                        }
                    }
                }
            } catch (Exception $exception) {
                $message = $exception->getMessage();
                $log->error('Import snapshot failed', [
                    'message' => $message,
                    'warehouse_id' => $warehouse->getId(),
                ]);
            }
        }
    }

    /**
     * @param string $warehouseName
     * @param $date
     * @return array
     * @throws Exception
     */
    private function getFiles(string $warehouseName, $date = null) : array
    {
        $fileDate = ($date ? new Carbon($date) : Carbon::now())->format('Ymd');
        $uploadPath = $this->config->get('app.gglobal_inventory_path');
        $path = $uploadPath.DIRECTORY_SEPARATOR."{$warehouseName}_{$fileDate}*.csv";
        return glob($path);
    }

    private function inventoryImport(Warehouse $warehouse, WarehouseSnapshot $snapshot)
    {
        $snapshot->setStatus(WarehouseSnapshot::PROCESSING_STATUS)->save();

        // 1) import to gg_wh_inventory,
        GgWarehouseInventory::refreshInventoriesByWarehouse($warehouse->getId(), $snapshot->getFile());

        // 2) import to warehouse_inventory,
        WarehouseInventory::syncWithGgWarehouseInventory($warehouse->getId());

        // 3) update inventory_quantity table
        InventoryQuantity::syncQuantityWithGglobal();

        $snapshot->setStatus(WarehouseSnapshot::FINISHED_STATUS)->save();
    }
}
