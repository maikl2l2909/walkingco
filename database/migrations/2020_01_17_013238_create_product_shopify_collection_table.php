<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateProductShopifyCollectionTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('product_shopify_collection', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('shopify_store_collection_id');
            $table->unsignedBigInteger('store_product_id');
            $table->integer('order')->nullable();
            $table->timestamps();

            $table->foreign('shopify_store_collection_id')
                ->references('id')
                ->on('shopify_store_collections')
                ->onDelete('cascade');
            $table->foreign('store_product_id')
                ->references('id')
                ->on('store_products')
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
        Schema::dropIfExists('product_shopify_collection');
    }
}
