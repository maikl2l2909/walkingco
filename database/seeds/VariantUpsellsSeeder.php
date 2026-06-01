<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VariantUpsellsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement("INSERT into variant_upsells (product_sku,addon_sku,price) SELECT product_sku,addon_sku,SUBSTR(Price,2) from db_temp_addons;");
    }
}
