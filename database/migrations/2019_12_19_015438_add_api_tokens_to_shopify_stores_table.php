<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddApiTokensToShopifyStoresTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('shopify_stores', function (Blueprint $table) {
            $table->string('token_1')->nullable()->after('token');
            $table->string('token_2')->nullable()->after('token_1');
            $table->string('token_3')->nullable()->after('token_2');
            $table->string('token_4')->nullable()->after('token_3');
            $table->string('token_5')->nullable()->after('token_4');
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
            $table->dropColumn(['token_1', 'token_2', 'token_3', 'token_4', 'token_5']);
        });
    }
}
