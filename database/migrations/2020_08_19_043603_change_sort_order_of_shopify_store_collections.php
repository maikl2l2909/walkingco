<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

class ChangeSortOrderOfShopifyStoreCollections extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `shopify_store_collections` 
            MODIFY COLUMN `sort_order` 
            ENUM('manual', 'best_sellers', 'title_asc', 'title_desc', 'price_asc', 'price_desc', 'date_asc', 'date_desc', 'gross_margin') 
            NOT NULL;");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `shopify_store_collections` 
            MODIFY COLUMN `sort_order` 
            ENUM('manual', 'best_sellers', 'title_asc', 'title_desc', 'price_asc', 'price_desc', 'date_asc', 'date_desc') 
            NOT NULL;");
    }
}
