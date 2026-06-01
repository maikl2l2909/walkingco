<?php

namespace App\Console\Commands\Shiphero;

use App\Mail\ShipheroNotification;
use App\Models\ShipheroSyncBatch;
use App\Models\Variant;
use App\Models\Warehouse\Warehouse;
use App\Models\WarehouseInventory;
use App\Repositories\Warehouse\WarehouseRepository;
use App\Services\S3;
use App\Services\Shiphero;
use App\Services\Logger\Shiphero as Logger;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use League\Csv\CannotInsertRecord;
use League\Csv\Writer;

class ShipheroInventoryPush extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:inventory-push {--warehouse_id=} {--optional}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Push csv files to Shiphero service.';

    private $shiphero;
    private $writer;
    private $s3;
    private $log;

    private const SHIPHERO_SERVER_ERROR_CODE = 504;
    private const S3_PATH = 'shiphero' . DIRECTORY_SEPARATOR . 'inventory_sync';

    /**
     * Create a new command instance.
     *
     * @param S3         $storage
     * @param Shiphero   $shiphero
     * @param Logger     $log
     */
    public function __construct(S3 $storage, Shiphero $shiphero, Logger $log)
    {
        parent::__construct();
        $this->shiphero = $shiphero;
        $this->s3 = $storage;
        $this->log = $log;
    }

    /**
     * @param Mailer $mail
     * Execute the console command.
     */
    public function handle(Mailer $mail, WarehouseRepository $warehouseRepository)
    {
        $this->info('Shiphero inventory sync is started');
        $warehouses = $this->option('warehouse_id') ?
            [$warehouseRepository->getByShipheroId($this->option('warehouse_id'))] :
            $warehouseRepository->getAll();

        /** @var Warehouse $warehouse */
        foreach ($warehouses as $warehouse) {
            try {
                if ($warehouse->isDropship() || !$warehouse->isInventoryPushable()) continue;

                $lastUpdated = WarehouseInventory::getLastUpdatedByWarehouse($warehouse->id);
                if(!empty($lastUpdated)
                    && Carbon::now()->subHours(12)->greaterThan($lastUpdated->updated_at)
                    && $this->option('optional')){
                    return;
                }
                $warehouseNameLow = strtolower($warehouse->getName());
                $this->abortStuckSyncBatches($warehouse);

                $mail->send(
                    new ShipheroNotification($warehouse->getName() . 'Shiphero inventory sync process is started for ' . $warehouse->getName() . ' warehouse')
                );

                $isEmptyFile = true;
                $this->createWhCsv($warehouseNameLow . '.csv');

                Variant::query()
                    ->select('products.id', 'products.sku', 'wi.available_qty as qty')
                    ->join('warehouse_inventory as wi', 'wi.sku', '=', 'products.sku')
                    ->join('warehouses as w', function($join) use ($warehouse) {
                        $join->on('w.id', '=', 'wi.warehouse_id');
                        $join->on('w.id', '=', DB::raw("'{$warehouse->getId()}'"));
                    })
                    ->join('shiphero_inventory as si', function ($join) use ($warehouse) {
                        $join->on('si.sku', '=', 'wi.sku');
                        $join->on('si.warehouse_id', '=', DB::raw("'{$warehouse->getId()}'"));
                    })
                    ->whereColumn('wi.available_qty', '!=', 'si.qty')
                    ->chunk(10000, function ($inventories) use (&$isEmptyFile, $warehouse) {
                        $this->insertRows($inventories, $warehouse->getName());
                        if ($isEmptyFile && count($inventories) > 0) {
                            $isEmptyFile = false;
                        }
                    });

                if (!$isEmptyFile) {
                    $url = $this->s3->upload(
                        storage_path('app/' . $warehouseNameLow . '.csv'),
                        self::S3_PATH . DIRECTORY_SEPARATOR . $warehouseNameLow . '_' . time() . '.csv'
                    );

                    $response = $this->shiphero->createInventorySyncBatch($warehouse->getShipheroId(), $url);
                    if (!empty($response)) {
                        ShipheroSyncBatch::create([
                            'warehouse_id' => $warehouse->getShipheroId(),
                            'sync_id' => $response,
                            'file_url' => $url,
                            'status' => 'pending',
                        ]);
                    }
                } else {
                    $syncId = isset($response) ? 'Sync_id: '.$response : '';
                    $message = 'There is an empty file that was skipped for ' . $warehouse->getName() . ' warehouse. ' . $syncId;
                    $mail->send(new ShipheroNotification($message));
                    $this->log->info($message);
                }
            } catch (Exception $exception) {
                if ($exception->getCode() === self::SHIPHERO_SERVER_ERROR_CODE) {
                    ShipheroSyncBatch::create([
                        'warehouse_id' => $warehouse->getShipheroId(),
                        'file_url' => $url ?? '',
                        'status' => 'pending',
                    ]);
                }
                $syncId = isset($response) ? 'Sync_id: '.$response : '';
                $message = 'Shiphero inventory pushing to ' . $warehouse->getName() . ' warehouse failed. ' . $syncId . ' ' . $exception->getMessage();
                $mail->send(new ShipheroNotification($message, true));
                $this->log->error($message);
            }
            $this->info('Shiphero inventory sync is finished');
        }
    }

    private function insertRows($inventories, $defaultLocation = 'Unassigned')
    {
        $rows = [];
        foreach ($inventories as $inventory) {
            $rows[] = [
                $inventory->sku,
                $inventory->qty,
                ! empty($inventory->action) ? $inventory->action : 'replace',
                ! empty($inventory->location) ? $inventory->location : $defaultLocation,
                (! empty($inventory->reason) ? $inventory->reason : 'system update').' '.Carbon::now()
                    ->toDateTimeString(),
            ];
        }

        $this->writer->insertAll($rows);
    }

    /**
     * @param string $fileName
     *
     * @throws CannotInsertRecord
     */
    private function createWhCsv(string $fileName)
    {
        $this->writer = Writer::createFromPath(storage_path('app/' . $fileName), 'w+');
        $columns = [
            'sku',
            'quantity',
            'action',
            'location',
            'reason',
        ];
        $this->writer->insertOne($columns);
    }

    private function abortStuckSyncBatches(Warehouse $warehouse)
    {
        $stuckBatches = ShipheroSyncBatch::getStuckBatchIds($warehouse->getShipheroId());

        foreach ($stuckBatches as $stuckBatch) {
            if (empty($stuckBatch->sync_id)) {
                continue;
            }

            try {
                $this->shiphero->abortInventorySyncBatch($stuckBatch->sync_id);
            } catch (Exception $e) {
                $this->log->error('Aborting of a stuck batch failed.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
