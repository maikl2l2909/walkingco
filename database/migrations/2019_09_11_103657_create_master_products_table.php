<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMasterProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('master_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('product_description')->nullable();
            $table->string('product_name')->default('');
            $table->string('company_id', 5);
            $table->integer('division_id');
            $table->integer('department_id');
            $table->integer('class_id');
            $table->integer('vendor_id');
            $table->integer('style_id');
            $table->integer('color_id');
            $table->string('clsvenstyclr', 16);
            $table->string('clsvensty', 13);
            $table->timestamp('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('master_products');
    }
}
