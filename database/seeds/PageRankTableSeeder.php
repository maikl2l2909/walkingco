<?php

use Illuminate\Database\Seeder;

// composer require laracasts/testdummy
use Illuminate\Support\Facades\DB;
use Laracasts\TestDummy\Factory as TestDummy;

class PageRankTableSeeder extends Seeder
{
    public function run()
    {
        DB::statement("INSERT IGNORE INTO page_rank(page, page_views)
          SELECT IF(INSTR(Page, '?')=0, TRIM(Page), TRIM(SUBSTR(Page, 1, INSTR(Page, '?')-1 ))), Users 
          From db_ga_urls WHERE Page not like '%/p/%'");
    }
}
