<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('company_id', 5);
            $table->bigInteger('ip_sku');
            $table->string('ip_description')->default('');
            $table->string('product_short_name')->default('');
            $table->integer('division_id');
            $table->integer('department_id');
            $table->integer('class_id');
            $table->integer('vendor_id');
            $table->integer('style_id');
            $table->integer('color_id');
            $table->integer('size_id');
            $table->string('sku',50);
            $table->string('gtin',50)->nullable();
            $table->string('created_at',20)->nullable();
            $table->string('last_modified_date',20)->nullable();
            $table->string('wac_code')->nullable();
            $table->tinyInteger('export_flag')->nullable();
            $table->integer('footbed_id')->nullable();
            $table->decimal('actual_costs')->default(0);
            $table->decimal('last_valued_cost')->default(0);
            $table->decimal('original_price')->default(0);
            $table->decimal('current_price')->default(0);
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
        Schema::dropIfExists('products');
    }
}
