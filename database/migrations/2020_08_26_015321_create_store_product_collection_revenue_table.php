<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStoreProductCollectionRevenueTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('store_product_collection_revenue', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('store_collection_id');
            $table->unsignedBigInteger('store_product_id');
            $table->decimal('revenue')->default(0);
            $table->timestamps();

            $table->foreign('store_collection_id')
                ->references('id')
                ->on('shopify_store_collections')
                ->onDelete('CASCADE');
            $table->foreign('store_product_id')
                ->references('id')
                ->on('store_products')
                ->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('store_product_collection_revenue');
    }
}
