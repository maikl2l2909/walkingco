<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateTwcProducttagTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('twc_producttag')) {
            Schema::create('twc_producttag', function (Blueprint $table) {
                $table->string('company_id');
                $table->integer('product_tag_id');
                $table->string('product_tag_name');
                $table->integer('product_tag_seq');
                $table->string('product_tag_url');
                $table->integer('group_id');
                $table->integer('product_tag_shown_in_brand');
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
        Schema::dropIfExists('twc_producttag');
    }
}
