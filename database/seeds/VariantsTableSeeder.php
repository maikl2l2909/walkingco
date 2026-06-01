<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VariantsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement("UPDATE products p SET clsvenstyclr=CONCAT( LPAD(p.class_id,4,0), LPAD(p.vendor_id,5,0), LPAD(p.style_id,4,0), LPAD(p.color_id,3,0)) WHERE clsvenstyclr='';");
        DB::statement("UPDATE products p SET clsvensty=CONCAT( LPAD(p.class_id,4,0), LPAD(p.vendor_id,5,0), LPAD(p.style_id,4,0)) WHERE clsvensty='';");
    }
}
