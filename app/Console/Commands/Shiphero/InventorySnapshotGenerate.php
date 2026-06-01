<?php

namespace App\Console\Commands\Shiphero;

use App\Mail\InventorySnapshotNotification;
use App\Models\Shiphero\InventorySnapshot;
use App\Repositories\Warehouse\WarehouseRepository;
use App\Services\Logger\InventorySnapshot as Logger;
use App\Services\Shiphero\Api;
use App\Services\Shiphero\Snapshot\InventoryGenerateSnapshotInput;
use Exception;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Contracts\Mail\Mailer;

class InventorySnapshotGenerate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory-snapshot:generate {--warehouse_id=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate inventory snapshot';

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
     * @param Mailer              $mail
     * @param Repository          $config
     * @param Logger              $log
     *
     * @throws Exception
     */
    public function handle(
        Api $shiphero,
        WarehouseRepository $warehouseRepository,
        Mailer $mail,
        Repository $config,
        Logger $log
    ) {
        $shiphero->setCredentials();
        $warehouses = $this->option('warehouse_id') ?
            [$warehouseRepository->getByShipheroId($this->option('warehouse_id'))] :
            $warehouseRepository->getAll();

        foreach ($warehouses as $warehouse) {
            try {
                $mail->send(new InventorySnapshotNotification($warehouse->getName() .' Inventory snapshot generation is started'));
                $snapshotInput = new InventoryGenerateSnapshotInput(
                    $warehouse->getShipheroId(),
                    $config->get('mail.shiphero.notification_email')
                );
                $snapshot = $shiphero->inventoryGenerateSnapshot($snapshotInput);
                InventorySnapshot::createSnapshot($snapshot);
            } catch (Exception $exception) {
                $mail->send(new InventorySnapshotNotification($warehouse->getName() .' Inventory snapshot generation failed. Error: ' . $exception->getMessage()));
                $log->error($warehouse->getName() .' Generate inventory snapshot failed', [
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
