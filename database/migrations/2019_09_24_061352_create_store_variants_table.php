<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStoreVariantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('store_variants', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('store_product_id');
            $table->unsignedBigInteger('variant_id');
            $table->bigInteger('shopify_variant_id')->nullable();
            $table->bigInteger('inventory_item_id')->nullable();
            $table->boolean('deleted');
            $table->timestamp('created_at');
            $table->foreign('store_product_id')
                ->references('id')->on('store_products')
                ->onDelete('cascade');
            $table->foreign('variant_id')
                ->references('id')->on('products')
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
        Schema::dropIfExists('store_variants');
    }
}
