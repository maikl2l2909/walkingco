<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateShipheroSyncBatchesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('shiphero_sync_batches', function (Blueprint $table) {
           $table->increments('id');
            $table->string('warehouse_id');
            $table->string('sync_id')->nullable();
            $table->string('file_url')->nullable();
            $table->enum('status', ['pending', 'failed', 'completed', 'processing'])->default('pending');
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
        Schema::dropIfExists('shiphero_sync_batches');
    }
}
