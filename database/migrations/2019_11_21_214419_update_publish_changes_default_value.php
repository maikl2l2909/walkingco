<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

class UpdatePublishChangesDefaultValue extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `master_products` MODIFY `publish_changes` tinyint(1) DEFAULT 1;");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `master_products` MODIFY `publish_changes` tinyint(1) DEFAULT 0;");
    }
}
