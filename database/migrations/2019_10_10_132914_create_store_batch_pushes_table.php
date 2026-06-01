<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStoreBatchPushesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('store_batch_pushes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('ids');
            $table->enum('status', ['publish', 'unpublish']);
            $table->enum('push_status', ['completed', 'failed', 'pending', 'processing']);
            $table->string('message', 1000)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('store_batch_pushes');
    }
}
