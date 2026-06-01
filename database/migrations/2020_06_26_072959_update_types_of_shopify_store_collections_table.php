<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

class UpdateTypesOfShopifyStoreCollectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `shopify_store_collections` MODIFY COLUMN `type` ENUM( 'manual', 'automated', 'automated_sql', 'automated_csv') NOT NULL;");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `shopify_store_collections` MODIFY COLUMN `type` ENUM( 'manual', 'automated', 'automated_sql') NOT NULL;");
    }
}
