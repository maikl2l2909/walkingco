<?php

namespace App\Console\Commands\Shiphero;

use App\Models\InventoryLocation;
use App\Models\InventoryQuantity;
use App\Models\ShipheroSyncBatch;
use App\Models\Variant;
use App\Services\S3;
use App\Services\Shiphero;
use DateTime;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use League\Csv\Writer;

class InventoryResetUnassigned extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:inventory-reset-unassigned';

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

    private CONST PRIMARY_FILENAME = 'primary.csv',
        SHIPHERO_SERVER_ERROR_CODE = 504;

    /**
     * Create a new command instance.
     *
     * @param S3         $storage
     * @param Shiphero   $shiphero
     * @param Repository $config
     */
    public function __construct(S3 $storage, Shiphero $shiphero, Repository $config)
    {
        parent::__construct();
        $this->config   = $config;
        $this->shiphero = $shiphero;
        $this->s3       = $storage;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            $isEmptyFile = true;

            $this->createWhCsv(self::PRIMARY_FILENAME);

            $inventories = InventoryLocation::from('inventory_locations')
                ->selectRaw('0 qty, inventory_locations.sku')
                ->join('shiphero_items as si', 'si.sku', '=', 'inventory_locations.sku')
                ->groupBy('inventory_locations.sku')
                //->join('inventory_quantities as iq', 'iq.sku', '=', 'inventory_locations.sku');
                ->get()
            ;

            $this->insertRows($inventories);
            if ($isEmptyFile && count($inventories) > 0) {
                $isEmptyFile = false;
            }

            if ( ! $isEmptyFile) {
                $url = $this->s3->upload(
                    storage_path('app/'.self::PRIMARY_FILENAME),
                    $this->config->get('app.primary_dir').'primary_'.time().'.csv');

                $response = $this->shiphero->createInventorySyncBatch(
                    $this->config->get('app.shiphero_primary_id'),
                    $url
                );

                if ( ! empty($response)) {
                    ShipheroSyncBatch::create([
                        'warehouse_id' => $this->config->get('app.shiphero_primary_id'),
                        'sync_id'      => $response,
                        'file_url'     => $url,
                        'status'       => 'pending',
                    ]);
                }
            } else {
                Log::warning('There is an empty file that was skipped for primary warehouse.');
            }
        } catch (\Exception $exception) {
            if ($exception->getCode() === self::SHIPHERO_SERVER_ERROR_CODE) {
                ShipheroSyncBatch::create([
                    'warehouse_id' => $this->config->get('app.shiphero_primary_id'),
                    'file_url'     => $url,
                    'status'       => 'pending',
                ]);
            }
            Log::error('Shiphero inventory pushing failed: '.$exception->getMessage());
        }
    }

    private function insertRows($inventories)
    {
        $rows = [];
        foreach ($inventories as $inventory) {
            $rows[] = [
                $inventory->sku,
                $inventory->qty,
                'replace',
                'system update '.Carbon::now()->toDateTimeString(),
            ];
        }

        $this->writer->insertAll($rows);
    }

    private function createWhCsv($fileName)
    {
        $this->writer = Writer::createFromPath(storage_path('app/'.$fileName), 'w+');
        $this->writer->insertOne([
            'sku',
            'quantity',
            'action',
            'reason',
        ]);
    }
}
