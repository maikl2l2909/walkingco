<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMarginToStoreProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('store_products', function (Blueprint $table) {
            $table->decimal('d3_revenue')->after('last_revenue');
            $table->decimal('d3_margin')->after('d3_revenue');
            $table->decimal('d30_revenue')->after('d3_margin');
            $table->decimal('d30_margin')->after('d30_revenue');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('store_products', function (Blueprint $table) {
            $table->dropColumn(['d3_revenue', 'de_margin', 'd30_revenue', 'd30_margin']);
        });
    }
}
