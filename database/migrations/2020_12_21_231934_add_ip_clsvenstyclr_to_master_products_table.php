<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIpClsvenstyclrToMasterProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('master_products', function (Blueprint $table) {
            $table->string('ip_clsvenstyclr', 16)->after('clsvensty');
            $table->string('ip_clsvensty', 13)->after('ip_clsvenstyclr');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('master_products', function (Blueprint $table) {
            $table->dropColumn(['ip_clsvenstyclr', 'ip_clsvensty']);
        });
    }
}
