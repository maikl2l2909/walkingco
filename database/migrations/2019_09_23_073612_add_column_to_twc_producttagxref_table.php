<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnToTwcProducttagxrefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('twc_producttagxref', function (Blueprint $table) {
            $table->bigInteger('id');
            $table->index(['company_id', 'clsvenstyclr']);
        });
        DB::statement("ALTER TABLE `twc_producttagxref` MODIFY `company_id` VARCHAR(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        DB::statement("ALTER TABLE `twc_producttagxref` MODIFY `clsvenstyclr` VARCHAR(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('twc_producttagxref', function (Blueprint $table) {
            $table->dropColumn('id');
            $table->dropIndex(['company_id', 'clsvenstyclr']);
        });
        DB::statement("ALTER TABLE `twc_producttagxref` MODIFY `company_id` VARCHAR(255) CHARACTER SET utf8;");
        DB::statement("ALTER TABLE `twc_producttagxref` MODIFY `clsvenstyclr` VARCHAR(255) CHARACTER SET utf8;");
    }
}
