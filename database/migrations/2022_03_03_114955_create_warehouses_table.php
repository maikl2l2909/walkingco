<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateWarehousesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->increments('id');
            $table->string('shiphero_id');
            $table->string('name');
            $table->string('snapshot_file')->nullable();
            $table->enum('platform', ['primary', 'gglobal', 'dropship'])->default('gglobal');
            $table->boolean('inventory_pushable')->default(true);
            $table->boolean('orders_fillable')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('warehouses');
    }
}
