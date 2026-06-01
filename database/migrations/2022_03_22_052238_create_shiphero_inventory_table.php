<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateShipheroInventoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('shiphero_inventory', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('sku', 20);
            $table->integer('qty');
            $table->integer('warehouse_id')->unsigned();
            $table->unique(['sku', 'warehouse_id'], 'sku_warehouse_unique');
            $table->timestamps();

            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses')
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
        Schema::dropIfExists('shiphero_inventory');
    }
}
