<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateInventoryQuantitiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('inventory_quantities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('company_id', 5);
            $table->string('sku', 50);
            $table->integer('qty');
            $table->timestamp('updated_at');
            $table->unique(['company_id', 'sku']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('inventory_quantities');
    }
}
