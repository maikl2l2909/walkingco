<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddHandleToShopifyStoreCollectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('shopify_store_collections', function (Blueprint $table) {
            $table->string('handle')->after('title');
            $table->unique(['store_id', 'handle']);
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
            $table->dropColumn('handle');
            $table->dropIndex('shopify_store_collections_store_id_handle_unique');
        });
    }
}
