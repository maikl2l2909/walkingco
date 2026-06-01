<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateColorFamiliesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('color_families', function (Blueprint $table) {
            $table->increments('id');
            $table->string('color_name');
            $table->string('color_family_name');
            $table->string('company_id', 5);
            $table->timestamp('updated_at');
            $table->unique(['company_id', 'color_name']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('color_families');
    }
}
