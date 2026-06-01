<?php

namespace App\Services\Shiphero\Snapshot;

use App\Models\InventoryQuantity;
use App\Models\Shiphero\InventorySnapshot;
use App\Models\ShipheroDropshipInventory;
use App\Models\ShipheroInventory;
use App\Models\Warehouse\Warehouse;
use App\Services\Logger\InventorySnapshot as Logger;

class Importer
{
    /**
     * @var Logger
     */
    private $log;

    /**
     * Importer constructor.
     *
     * @param Logger $log
     */
    public function __construct(Logger $log)
    {
        $this->log = $log;
    }

    public function import(InventorySnapshot $inventorySnapshot, Warehouse $warehouse)
    {
        $snapshotData = $this->loadSnapshotData($inventorySnapshot->getSnapshotUrl());
        $filePath = $this->makeCsvFile($snapshotData, $inventorySnapshot, $warehouse);

        if (empty($filePath)) {
            $this->log->info('Snapshot was not imported', [
                'snapshot id' => $inventorySnapshot->getSnapshotId()
            ]);

            return;
        }

        ShipheroInventory::importDataFromSnapshot($filePath, $warehouse->getId());

        $inventorySnapshot->setImported(true)->save();
    }

    public function loadSnapshotData($url)
    {
        $contents = file_get_contents($url);

        return json_decode($contents, true);
    }

    public function makeCsvFile($snapshotData, InventorySnapshot $inventorySnapshot, Warehouse $warehouse) : ?string
    {
        if (empty($snapshotData) || !key_exists('products', $snapshotData)) {
            return null;
        }

        $isDropshipWarehouse = $warehouse->isDropship();

        $file = 'app/'.$warehouse->getName().'.csv';
        $filePath = storage_path($file);
        $fp = fopen($filePath, 'w');
        fputcsv($fp, ['sku', 'quantity']);

        foreach ($snapshotData['products'] as $product) {
            try {
                if (strlen($product['sku']) !== 20) {
                    continue;
                }

                if (!key_exists($inventorySnapshot->getWarehouseId(), $product['warehouse_products'])) {
                    continue;
                }

                if ($isDropshipWarehouse) {
                    $quantity = $product['warehouse_products'][$inventorySnapshot->getWarehouseId()]['available'];
                    fputcsv($fp, [$product['sku'], $quantity]);
                } else {
                    $companyId = $this->getCompanyId($product['vendors']);
                    $quantity = $product['warehouse_products'][$inventorySnapshot->getWarehouseId()]['available'];

                    if ($quantity > 10000) {  // virtual units has quantity more than 10000
                        $quantity = 0;
                    }

                    fputcsv($fp, [$product['sku'], $quantity, $companyId]);
                }
            } catch (\Exception $exception) {
                $this->log->error('Adding line to file failed', [
                    'sku' => $product['sku'],
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        fclose($fp);

        return $filePath;
    }

    private function getCompanyId($vendors) : string
    {
        $companyId = '01';
        $bigDogsVendors = collect(['Big Dogs', 'BigDogs']);
        $productVendors = collect($vendors)
            ->pluck('vendor_name')
            ->unique()
            ->toArray();

        $bigDogs = $bigDogsVendors->intersect($productVendors);

        if ($bigDogs->count() > 0) {
            $companyId = '02';
        }

        return $companyId;
    }
}
