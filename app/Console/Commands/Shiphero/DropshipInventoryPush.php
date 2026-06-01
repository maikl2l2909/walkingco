<?php

namespace App\Console\Commands\Shiphero;

use App\Mail\ShipheroNotification;
use App\Models\ShipheroSyncBatch;
use App\Models\Variant;
use App\Models\Warehouse\Warehouse;
use App\Repositories\Warehouse\WarehouseRepository;
use App\Services\S3;
use App\Services\Shiphero;
use App\Services\Logger\Shiphero as Logger;
use Exception;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use League\Csv\CannotInsertRecord;
use League\Csv\Writer;

class DropshipInventoryPush extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:dropship-inventory-push {--period=} {--optional}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Push csv files to Shiphero service.';

    private $shiphero;
    private $writer;
    private $config;
    private $s3;
    private $log;
    private $warehouses;

    private const DROPSHIP_FILENAME = 'dropship.csv',
        SHIPHERO_SERVER_ERROR_CODE = 504;

    /**
     * Create a new command instance.
     *
     * @param S3                  $storage
     * @param Shiphero            $shiphero
     * @param Repository          $config
     * @param Logger              $log
     * @param WarehouseRepository $warehouses
     */
    public function __construct(S3 $storage, Shiphero $shiphero, Repository $config, Logger $log, WarehouseRepository $warehouses)
    {
        parent::__construct();
        $this->config = $config;
        $this->shiphero = $shiphero;
        $this->s3 = $storage;
        $this->log = $log;
        $this->warehouses = $warehouses;
    }

    /**
     * @param Mailer $mail
     * Execute the console command.
     */
    public function handle(Mailer $mail)
    {
        $this->info('Shiphero inventory sync is started');
        try {
            /** @var Warehouse $warehouseDropship */
            $warehouseDropship = $this->warehouses->getDropshipWarehouse();

            if (!$warehouseDropship) {
                throw new Exception('Dropship warehouse not found');
            }

            $lastDropshipProcess = ShipheroSyncBatch::getLastDropshipProcess(
                $warehouseDropship->getShipheroId()
            );

            if ($lastDropshipProcess
                && Carbon::now()->subHours(6)->lessThan($lastDropshipProcess->created_at)
                && $this->option('optional')) {
                return;
            }

            $this->abortStuckSyncBatches($warehouseDropship->getShipheroId());

            $mail->send(
                new ShipheroNotification('Shiphero inventory sync process is started for Dropship warehouse')
            );

            $isEmptyFile = true;
            $this->createWhCsv(self::DROPSHIP_FILENAME);

            Variant::select('products.id', 'products.sku', 'di.qty')
                ->join('dropship_inventory as di', 'di.gtin', '=', 'products.gtin')
                ->join('shiphero_inventory as si', function ($join) use ($warehouseDropship) {
                    $join->on('si.sku', '=', 'products.sku');
                    $join->on('si.warehouse_id', '=', DB::raw("'{$warehouseDropship->getId()}'"));
                })
                ->whereColumn('di.qty', '!=', 'si.qty')
                ->chunk(10000, function ($inventories) use (&$isEmptyFile) {
                    $this->insertRows($inventories, 'dropship');
                    if ($isEmptyFile && count($inventories) > 0) {
                        $isEmptyFile = false;
                    }
                });

            if ( ! $isEmptyFile) {
                $url = $this->s3->upload(
                    storage_path('app/'.self::DROPSHIP_FILENAME),
                    $this->config->get('app.dropship_dir').'dropship_'.time().'.csv'
                );

                $response = $this->shiphero->createInventorySyncBatch(
                    $warehouseDropship->getShipheroId(),
                    $url
                );
                if ( ! empty($response)) {
                    ShipheroSyncBatch::create([
                        'warehouse_id' => $warehouseDropship->getShipheroId(),
                        'sync_id' => $response,
                        'file_url' => $url,
                        'status' => 'pending',
                    ]);
                }
            } else {
                $syncId = isset($response) ? 'Sync_id: '.$response : '';
                $message = 'There is an empty file that was skipped for Dropship warehouse. '.$syncId;
                $mail->send(new ShipheroNotification($message));
                $this->log->info($message);
            }
        } catch (Exception $exception) {
            if ($exception->getCode() === self::SHIPHERO_SERVER_ERROR_CODE) {
                ShipheroSyncBatch::create([
                    'warehouse_id' => $warehouseDropship->getShipheroId(),
                    'file_url' => $url ?? '',
                    'status' => 'pending',
                ]);
            }
            $syncId = isset($response) ? 'Sync_id: '.$response : '';
            $message = 'Shiphero inventory pushing to dropship warehouse failed. '.$syncId.' '.$exception->getMessage();
            $mail->send(new ShipheroNotification($message, true));
            $this->log->error($message);
        }

        $this->info('Shiphero inventory sync is finished');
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
        $this->writer = Writer::createFromPath(storage_path('app/'.$fileName), 'w+');
        $columns = [
            'sku',
            'quantity',
            'action',
            'location',
            'reason',
        ];
        $this->writer->insertOne($columns);
    }

    private function abortStuckSyncBatches(string $dropshipWhId)
    {
        $stuckBatches = ShipheroSyncBatch::getStuckBatchIds($dropshipWhId);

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
