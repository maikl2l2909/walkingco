<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStoreProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('store_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('store_id');
            $table->bigInteger('product_id')->unsigned()->nullable();
            $table->bigInteger('shopify_product_id')->nullable();
            $table->string('shopify_handle');
            $table->boolean('published');
            $table->boolean('deleted');
            $table->boolean('changes_published');
            $table->timestamp('created_at');
            $table->timestamp('last_pushed_at')->nullable();
            $table->foreign('store_id')
                ->references('id')->on('shopify_stores')
                ->onDelete('cascade');
            $table->foreign('product_id')
                ->references('id')->on('master_products')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('store_products');
    }
}
