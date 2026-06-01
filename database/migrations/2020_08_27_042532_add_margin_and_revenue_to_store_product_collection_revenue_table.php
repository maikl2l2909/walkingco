<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMarginAndRevenueToStoreProductCollectionRevenueTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('store_product_collection_revenue', function (Blueprint $table) {
            $table->decimal('d3_revenue')->after('revenue')->default(0);
            $table->decimal('d3_margin')->after('d3_revenue')->default(0);
            $table->decimal('d30_revenue')->after('d3_margin')->default(0);
            $table->decimal('d30_margin')->after('d30_revenue')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('store_product_collection_revenue', function (Blueprint $table) {
            $table->dropColumn(['d3_revenue', 'd3_margin', 'd30_revenue', 'd30_margin']);
        });
    }
}
