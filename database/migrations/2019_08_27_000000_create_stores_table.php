<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStoresTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('store_id')->unique();
            $table->integer('store_number');
            $table->string('store_name')->default('');
            $table->string('store_number_name')->default('');
            $table->string('district')->default('');
            $table->string('region')->default('');
            $table->string('create_datetime')->nullable();
            $table->string('update_datetime')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
      Schema::dropIfExists('stores');
    }
}
