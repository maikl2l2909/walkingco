<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateShipheroQuantitiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('shiphero_quantities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->integer('on_hand');
            $table->integer('available');
            $table->integer('reserved');
            $table->string('sku', 50)->index();
            $table->string('warehouse');
            $table->integer('backorder');
            $table->integer('sell_ahead');
            $table->integer('on_order');
            $table->integer('pending_return');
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
        Schema::dropIfExists('shiphero_quantities');
    }
}
