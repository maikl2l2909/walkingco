<?php

namespace App\Console\Commands;

use App\Models\MasterProductQuantity;
use App\Services\Logger\Logger;
use Illuminate\Console\Command;

class MasterProductQuantitiesUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'master-product-quantities:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update quantities in master_product_quantities table';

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
     *
     * @return mixed
     */
    public function handle(Logger $log)
    {
        try {
            MasterProductQuantity::updateQuantities();
        } catch (\Exception $exception) {
            $log->error('Master product quantities update failed.', [
                'Error message' => $exception->getMessage()
            ]);
        }
    }
}
