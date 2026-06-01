<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAddonGroupMasterProductTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('addon_group_master_product', function (Blueprint $table) {
            $table->unsignedInteger('addon_group_id');
            $table->unsignedBigInteger('master_product_id');

            $table->foreign('addon_group_id')
                ->references('id')
                ->on('addon_groups')
                ->onDelete('CASCADE');
            $table->foreign('master_product_id')
                ->references('id')
                ->on('master_products')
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
        Schema::dropIfExists('addon_group_master_product');
    }
}
