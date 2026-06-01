<?php

namespace App\Console\Commands\Shiphero;

use App\Mail\InventorySnapshotNotification;
use App\Models\InventoryQuantity;
use App\Models\Shiphero\InventorySnapshot;
use App\Models\Warehouse\Warehouse;
use App\Models\WarehouseInventory;
use App\Repositories\Warehouse\WarehouseRepository;
use App\Services\Logger\InventorySnapshot as Logger;
use App\Services\Shiphero\Api;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Carbon;
use App\Services\Shiphero\Snapshot\Importer;

class InventorySnapshotCheckStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:inventory-snapshot-check-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check status of inventory snapshots';

    /**
     * @var Mailer
     */
    private $mail;
    /**
     * @var Logger
     */
    private $log;
    /**
     * @var Api
     */
    private $shiphero;
    /**
     * @var Importer
     */
    private $importer;
    /**
     * @var WarehouseRepository
     */
    private $warehouseRepository;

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
     *
     * @param Api                 $shiphero
     * @param WarehouseRepository $warehouseRepository
     * @param Importer            $importer
     * @param Mailer              $mail
     * @param Logger              $log
     */
    public function handle(
        Api $shiphero,
        WarehouseRepository $warehouseRepository,
        Importer $importer,
        Mailer $mail,
        Logger $log
    ) {
        try {
            $this->mail = $mail;
            $this->log = $log;
            $this->shiphero = $shiphero;
            $this->importer = $importer;
            $this->warehouseRepository = $warehouseRepository;

            $inventorySnapshots = InventorySnapshot::getProcessing();
            $this->handleSnapshots($inventorySnapshots);
        } catch (Exception $exception) {
            $log->error('Checking inventory snapshot status failed', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param $inventorySnapshots
     *
     * @throws Exception
     */
    private function handleSnapshots($inventorySnapshots)
    {
        $this->shiphero->setCredentials();

        /** @var InventorySnapshot $inventorySnapshot */
        foreach ($inventorySnapshots as $inventorySnapshot) {
            try {
                $snapshot = $this->shiphero->inventorySnapshot($inventorySnapshot->getSnapshotId());
                $status = str_replace('InventorySnapshotStatus.', '', $snapshot['status']);

                switch ($status) {
                    case 'aborted':
                        $this->handleAbortedSnapshot($inventorySnapshot);
                        break;
                    case 'enqueued':
                    case 'pending':
                    case 'processing':
                        $this->handleProcessingSnapshot($inventorySnapshot, $snapshot);
                        break;
                    case 'error_unknown':
                    case 'error_all':
                    case 'error_partial':
                    case 'error':
                        $this->handleErrorSnapshot($inventorySnapshot, $snapshot);
                        break;
                    case 'success':
                        $this->handleSuccessSnapshot($inventorySnapshot, $snapshot);
                        break;
                }
            } catch (Exception $exception) {
                $this->log->error('Snapshot import failed', [
                    'snapshot_id' => $inventorySnapshot->getSnapshotId(),
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function handleAbortedSnapshot(InventorySnapshot $inventorySnapshot)
    {
        $inventorySnapshot->setStatus('failed')
            ->setMessage('Inventory snapshot was aborted')
            ->save();
    }

    private function handleProcessingSnapshot(InventorySnapshot $inventorySnapshot, $snapshot)
    {
        $timeLimitMin = Carbon::now()->subHours(3)->toDateTimeString();
        $timeLimitMax = Carbon::now()->subHours(4)->toDateTimeString();
        $message = 'Waiting for inventory snapshot more than three hours. Snapshot_id: '
            .$inventorySnapshot->getSnapshotId().'; '.$snapshot['error'];

        if ($timeLimitMin > $inventorySnapshot->getCreatedAt() && $inventorySnapshot->getCreatedAt() > $timeLimitMax) {
            $this->mail->send(new InventorySnapshotNotification($message));
        }
    }

    private function handleErrorSnapshot(InventorySnapshot $inventorySnapshot, $snapshot)
    {
        $inventorySnapshot->setStatus('failed')
            ->setMessage($snapshot['error'])
            ->save();

        $message = 'Inventory snapshot failed. Snapshot_id: '.$inventorySnapshot->getSnapshotId()
            .', snapshot_url: '.$inventorySnapshot->getSnapshotUrl().'; '.$snapshot['error'];

        $this->mail->send(new InventorySnapshotNotification($message, true));
    }

    private function handleSuccessSnapshot(InventorySnapshot $inventorySnapshot, $snapshot)
    {
        $inventorySnapshot->setStatus('completed')
            ->setSnapshotUrl($snapshot['snapshot_url'])
            ->save();

        $message = 'Inventory snapshot was successfully generated. Snapshot_id: '
            .$inventorySnapshot->getSnapshotId().', snapshot_url: '.$inventorySnapshot->getSnapshotUrl();
        $this->mail->send(new InventorySnapshotNotification($message));

        /** @var Warehouse $warehouse */
        $warehouse = $this->warehouseRepository->getByShipheroId($inventorySnapshot->getWarehouseId());
        $this->importer->import(
            $inventorySnapshot,
            $warehouse
        );

        if ($warehouse->isDropship()) {
            $this->call('shiphero:dropship-inventory-push');
        }

        if (!$warehouse->isDropship() && !$warehouse->isGglobalPlatform()) {
            // update warehouse_inventory
            WarehouseInventory::syncQuantityWithShiphero($warehouse->getId());

            // update inventory_quantities
            InventoryQuantity::syncQuantityWithGglobal();
        }
    }
}
