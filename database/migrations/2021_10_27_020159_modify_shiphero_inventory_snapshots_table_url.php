<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ModifyShipheroInventorySnapshotsTableUrl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `shiphero_inventory_snapshots` MODIFY `snapshot_url` varchar(600) DEFAULT NULL;");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `shiphero_inventory_snapshots` MODIFY `snapshot_url` varchar(255) DEFAULT NULL;");
    }
}
