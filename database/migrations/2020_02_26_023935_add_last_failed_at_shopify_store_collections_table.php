<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddLastFailedAtShopifyStoreCollectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('shopify_store_collections', function (Blueprint $table) {
            $table->timestamp('last_failed_at')->after('last_synced_at')->nullable();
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
            $table->dropColumn('last_failed_at');
        });
    }
}
