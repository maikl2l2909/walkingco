<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSizesColorsVendorsIndex extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->unique(['company_id','vendor_id']);
        });
        Schema::table('colors', function (Blueprint $table) {
            $table->unique(['company_id','clsvenstyclr']);
        });
        //todo drop cls index
        Schema::table('sizes', function (Blueprint $table) {
            $table->unique(['company_id','div_id','vendor_id','size_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropUnique('vendors_company_id_vendor_id_unique');
        });
        Schema::table('colors', function (Blueprint $table) {
            $table->dropUnique('colors_company_id_clsvenstyclr_unique');
        });
        Schema::table('sizes', function (Blueprint $table) {
            $table->dropUnique('sizes_company_id_div_id_vendor_id_size_id_unique');
        });
    }
}
