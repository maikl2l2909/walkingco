<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateTwcProducttagxrefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('twc_producttagxref')) {
            Schema::create('twc_producttagxref', function (Blueprint $table) {
                $table->string('company_id');
                $table->string('clsvenstyclr');
                $table->integer('product_tag_id');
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
        Schema::dropIfExists('twc_producttagxref');
    }
}
