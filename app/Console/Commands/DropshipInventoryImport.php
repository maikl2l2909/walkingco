<?php

namespace App\Console\Commands;

use App\Models\DropshipInventory;
use App\Services\Logger\DropshipInventoryImport as Logger;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;

class DropshipInventoryImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dropship-inventory:import {--file=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import Dropship Inventory from a file with a new formant';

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
     * @param Repository $config
     * @param Logger     $logger
     */
    public function handle(Repository $config, Logger $logger)
    {
        $this->info('Dropship Inventory import is started');

        try {
            $path = false;
            $uploadPath = $config->get('app.inventory_upload_path').DIRECTORY_SEPARATOR.'dropship_inventory'.DIRECTORY_SEPARATOR;
            $fileName = $this->option('file');

            if ( ! $fileName) {
                $dFiles = array_slice(scandir($uploadPath), 2);
                $regexp = "/^TWC".date('Ymd')."[0-9]*\.CSV/";
                $dropshipFiles = preg_grep($regexp, $dFiles);
                $dropshipFile = array_shift($dropshipFiles);
                if ($dropshipFile) {
                    $path = $uploadPath.$dropshipFile;
                }
            } else {
                $path = $uploadPath.$fileName;
            }

            if (file_exists($path)) {
                DropshipInventory::refreshDataWithNewFile($path);

                $this->call('inventory-snapshot:generate', [
                    '--warehouse_id' => $config->get('app.shiphero_dropship_id'),
                ]);
            }
        } catch (\Exception $exception) {
            $logger->error('Dropship Inventory import failed', [
                'error' => $exception->getMessage()
            ]);
        }

        $this->info('Dropship Inventory import is finished');
    }
}
