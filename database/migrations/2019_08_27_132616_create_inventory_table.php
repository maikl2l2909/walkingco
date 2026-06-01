<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateInventoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('inventory', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('product_id')->unique();
            $table->string('product_description')->default('');
            $table->string('product_short_description')->default('');
            $table->integer('division_id');
            $table->integer('department_id');
            $table->integer('subdepartment_id');
            $table->integer('class_id');
            $table->integer('vendor_id');
            $table->integer('style');
            $table->integer('color_id');
            $table->integer('size_id');
            $table->string('long_item_number')->nullable();
            $table->string('long_item_code_numeric')->nullable();
            $table->string('gender')->nullable();
            $table->string('footbed_code')->nullable();
            $table->string('footbed')->nullable();
            $table->string('create_datetime')->nullable();
            $table->string('update_datetime')->nullable();
            $table->integer('web_action_codes_attr_idx')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('inventory');
    }
}
