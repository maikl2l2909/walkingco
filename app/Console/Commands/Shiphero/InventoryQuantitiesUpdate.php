<?php

namespace App\Console\Commands\Shiphero;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InventoryQuantitiesUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:update-inventory-quantities';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update inventory quantities with data from shiphero.';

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
     */
    public function handle()
    {
        $this->info('Inventory quantities update is started');

        $query = <<<QRY
            UPDATE `inventory_quantities` iq
            INNER JOIN (select sku, sum(Available) as qty from shiphero_quantities group by sku) as sq 
              ON iq.sku = sq.sku
            SET iq.qty = sq.qty, iq.updated_at = NOW();
QRY;

        DB::statement($query);

        $this->info('Inventory quantities update is finished');
    }
}
