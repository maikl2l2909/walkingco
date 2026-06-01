<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateShopifyStoreCollectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('shopify_store_collections', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('store_id');
            $table->bigInteger('shopify_collection_id')->nullable();
            $table->string('title');
            $table->text('description');
            $table->enum('type', ['manual', 'automated', 'automated_sql']);
            $table->string('query', 5000);
            $table->enum('sort_order', ['manual', 'best_sellers', 'title_asc', 'title_desc', 'price_asc', 'price_desc', 'date_asc', 'date_desc']);
            $table->enum('update_frequency', ['daily', 'weekly', 'hourly']);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->foreign('store_id')
                ->references('id')
                ->on('shopify_stores')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('shopify_store_collections');
    }
}
