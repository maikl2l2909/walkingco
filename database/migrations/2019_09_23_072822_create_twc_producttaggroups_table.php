<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateTwcProducttaggroupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if ( ! Schema::hasTable('twc_producttaggroups')) {
            Schema::create('twc_producttaggroups', function (Blueprint $table) {
                $table->integer('company_id');
                $table->integer('group_id');
                $table->string('group_name');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('twc_producttaggroups');
    }
}
