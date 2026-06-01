<?php

namespace App\Console\Commands\Redirects;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProductRedirectsFillIn extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'product-redirects:fill';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Copy data from twc_redirects table into product_redirects';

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
     * @return mixed
     */
    public function handle()
    {
        DB::statement("INSERT IGNORE INTO product_redirects(clsvenstyclr, twc_old_url)
                                SELECT clsvenstyclr, twc_old_url FROM twc_redirects");

        DB::statement("INSERT IGNORE INTO page_rank(page, page_views)
                                SELECT twc_old_url, 1 FROM product_redirects");
    }
}
