<?php

use App\Models\VariantUpsells;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddAddonGroupIdToVariantUpsellsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        VariantUpsells::query()->truncate();

        Schema::table('variant_upsells', function (Blueprint $table) {
            $table->unsignedInteger('addon_group_id')->after('id');

            $table->foreign('addon_group_id')
                ->references('id')
                ->on('addon_groups')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('variant_upsells', function (Blueprint $table) {
            $table->dropColumn('addon_group_id');
        });
    }
}
