<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddLocationIdsToShopifyStores extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('shopify_stores', function (Blueprint $table) {
            $table->bigInteger('primary_location_id')
                ->nullable()
                ->after('enabled');
            $table->bigInteger('dropship_location_id')
                ->nullable()
                ->after('primary_location_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('shopify_stores', function (Blueprint $table) {
            $table->dropColumn(['primary_location_id', 'dropship_location_id']);
        });
    }
}
