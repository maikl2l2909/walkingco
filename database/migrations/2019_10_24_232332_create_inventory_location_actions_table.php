<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateInventoryLocationActionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('inventory_location_actions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('sku', 20);
            $table->string('location', 100);
            $table->integer('qty');
            $table->enum('action', ['change', 'replace']);
            $table->string('reason')->nullable();
            $table->unique(['sku', 'location']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('inventory_location_actions');
    }
}
