<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddDownweightFactorToShopifyStoreCollectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('shopify_store_collections', function (Blueprint $table) {
            $table->float('downweight_factor')
                ->after('update_frequency')
                ->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('shopify_store_collections', function (Blueprint $table) {
            $table->dropColumn('downweight_factor');
        });
    }
}
