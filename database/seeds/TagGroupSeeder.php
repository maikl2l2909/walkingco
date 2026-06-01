<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TagGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('tag_groups')
            ->insert([
                'company_id' => '02',
                'name' => 'BigDogs',
            ]);
    }
}
