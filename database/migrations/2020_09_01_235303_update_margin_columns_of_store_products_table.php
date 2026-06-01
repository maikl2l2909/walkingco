<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateMarginColumnsOfStoreProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('store_products', function(Blueprint $table) {
            $table->decimal('d3_revenue')->default(0)->after('last_revenue')->change();
            $table->decimal('d3_margin')->default(0)->after('d3_revenue')->change();
            $table->decimal('d30_revenue')->default(0)->after('d3_margin')->change();
            $table->decimal('d30_margin')->default(0)->after('d30_revenue')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
