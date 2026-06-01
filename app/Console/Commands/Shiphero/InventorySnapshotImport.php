<?php

namespace App\Console\Commands\Shiphero;

use App\Models\Shiphero\InventorySnapshot;
use App\Services\Logger\InventorySnapshot as Logger;
use App\Services\Shiphero\Snapshot\Importer;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;

class InventorySnapshotImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:snapshot:import {--dropship}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update (dropship) inventory quantities from shiphero inventory snapshot';
    /**
     * @var Logger
     */
    private $log;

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
     * @param Importer   $importer
     * @param Repository $config
     * @param Logger     $log
     */
    public function handle(Importer $importer, Repository $config, Logger $log)
    {
        $warehouse = $this->option('dropship')
            ? $config->get('app.shiphero_dropship_id')
            : $config->get('app.shiphero_primary_id');

        $inventorySnapshots = InventorySnapshot::getSnapshotsForImport($warehouse);

        /** @var InventorySnapshot $inventorySnapshot */
        foreach ($inventorySnapshots as $inventorySnapshot) {
            try {
                $importer->import(
                    $inventorySnapshot->getSnapshotUrl(),
                    $inventorySnapshot,
                    $this->option('dropship')
                );
            } catch (\Exception $exception) {
                $log->error($exception->getMessage());
            }
        }
    }
}
