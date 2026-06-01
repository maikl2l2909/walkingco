<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateGglobalTransferLogTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if ( ! Schema::hasTable('gglobal_transfer_log')) {
            Schema::create('gglobal_transfer_log', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->text('TRUCK_ID');
                $table->text('PALLET_ID');
                $table->text('CARTON_ID');
                $table->text('VENDOR_ID');
                $table->text('sku');
                $table->integer('quantity');
                $table->text('SHIP_DATE');
                $table->text('DELIVERY_DATE');
                $table->text('HTS');
                $table->text('COO');
                $table->text('upc');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('gglobal_transfer_log');
    }
}