<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePageRankTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('page_rank', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('page');
            $table->integer('page_views');
            $table->integer('unique_page_views')->nullable();
            $table->float('avg_time_on_page')->nullable();
            $table->integer('entrances')->nullable();
            $table->float('bounce_rate')->nullable();
            $table->float('percentage_of_exit')->nullable();
            $table->float('page_value')->nullable();
            $table->timestamps();
            $table->unique('page');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('page_rank');
    }
}
