<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateShipheroInventorySnapshotsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('shiphero_inventory_snapshots', function (Blueprint $table) {
            $table->increments('id');
            $table->string('warehouse_id');
            $table->string('snapshot_id')->nullable();
            $table->string('snapshot_url')->nullable();
            $table->enum('status', ['pending', 'failed', 'completed', 'processing'])->default('processing');
            $table->boolean('imported')->default(false);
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
        Schema::dropIfExists('shiphero_inventory_snapshots');
    }
}
