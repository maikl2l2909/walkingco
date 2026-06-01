<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EdDsFill extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ed-ds:fill';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill in ed_ds table on daily basis.';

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
        $this->info('Filling of ed_ds is started');

        $sql = <<<SQL
          INSERT INTO ed_ds (vendor_id, skuscount, qty, createdate) 
          SELECT vendor_id, COUNT(shp.gtin), SUM(qty), now() FROM dropship_inventory shp  
          INNER JOIN products p ON shp.gtin = p.gtin WHERE qty > 0 
          GROUP BY vendor_id;
SQL;

        DB::statement($sql);

        $this->info('Filling of ed_ds is finished');
    }
}
