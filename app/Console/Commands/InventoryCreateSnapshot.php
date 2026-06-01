<?php

namespace App\Console\Commands;

use App\Mail\ShipheroNotification;
use App\Models\Variant;
use League\Csv\Writer;
use App\Services\Logger\Logger;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailer;

class InventoryCreateSnapshot extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:create-snapshot';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export products, inventory, dropship inventory to .csv file';

    private CONST FILENAME = 'inventory_snapshot.csv',
        FIELDS = [
        'ip_description',
        'wac_code',
        'ip_clsvensty',
        'ip_clsvenstyclr',
        'sku',
        'gtin',
        'color_name',
        'brand_name',
        'size_friendly_name',
        'export_flag',
        'footbed_id',
        'actual_costs',
        'last_valued_cost',
        'original_price',
        'current_price',
        'price_status',
        'ndcd_oh',
        'ds_oh',
        'company_id',
        'department_id',
        'division_id',
        'vendor_id',
    ];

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
     * @param Logger $log
     * @param Repository $config
     * @param Mailer $mail
     *
     * @return mixed
     */
    public function handle(Logger $log, Repository $config, Mailer $mail)
    {
        try {
            $skuDuplicated = Variant::select('sku')
                ->groupBy('sku')
                ->havingRaw('count(sku) > 1')
                ->get()
                ->pluck('sku')
                ->toArray();

            if (!empty($skuDuplicated)) {
                $mail->send(new ShipheroNotification(array_merge(['Duplicate SKU'], $skuDuplicated)));
            }

            $uploadPath = $config->get('app.inventory_upload_path');
            $path = $uploadPath.DIRECTORY_SEPARATOR.self::FILENAME;
            $writer = Writer::createFromPath($path, 'w+');
            $writer->insertOne(self::FIELDS);
            $query = Variant::getQueryForCsvExport();
            $query->chunk(100000, function ($inventories) use ($log, $writer) {
                $rows = [];
                foreach ($inventories as $inventory) {
                    $rows[] = [
                        $inventory->ip_description,
                        $inventory->wac_code,
                        $inventory->ip_clsvensty,
                        $inventory->ip_clsvenstyclr,
                        $inventory->sku,
                        $inventory->gtin,
                        $inventory->color_name,
                        $inventory->brand_name,
                        $inventory->size_friendly_name,
                        $inventory->export_flag,
                        $inventory->footbed_id,
                        $inventory->actual_costs,
                        $inventory->last_valued_cost,
                        $inventory->original_price,
                        $inventory->current_price,
                        $inventory->price_status,
                        $inventory->ndcd_oh,
                        $inventory->ds_oh,
                        $inventory->company_id,
                        $inventory->department_id,
                        $inventory->division_id,
                        $inventory->vendor_id
                    ];
                }
                $writer->insertAll($rows);
            });
        } catch (\Exception $exception) {
            $log->error('Data export failed.', [
                'Error message' => $exception->getMessage()
            ]);
        }
    }
}
