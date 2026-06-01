<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;


/**
 * Class PageRank
 *
 * @package App\Models
 * @property $page
 * @property $page_views
 */
class PageRank extends Model
{
    protected static $unguarded = true;
    protected $table = 'page_rank';

    public static function addFromFile($path, $storeId)
    {
        $pdo = DB::connection()->getPdo();
        $eol = PHP_EOL;

        $query = <<<query
            LOAD DATA LOCAL INFILE '{$path}' 
            INTO TABLE page_rank  
            FIELDS TERMINATED BY ',' 
            OPTIONALLY ENCLOSED BY '\"' 
            LINES TERMINATED BY '{$eol}' 
            IGNORE 1 
            LINES (@col1) 
            SET `page` = IF( INSTR( @col1,'/p/')=1, @col1, IF(INSTR(@col1, '?')=0, TRIM(@col1), TRIM(SUBSTR(@col1, 1, INSTR(@col1, '?')-1 )))),
                `page_views` = 1,
                `store_id` = {$storeId},
                created_at = NOW(), 
                updated_at = NOW();
query;
        $pdo->exec($query);
        $pdo->exec("DELETE FROM page_rank where `page`=''");
    }

    public static function getChunkedPagesRank(Callable $callback, $storeId, $limit)
    {
        return self::select('page_rank.page')
            ->leftJoin('resolved_redirects as rr', 'rr.from', '=', 'page_rank.page')
            ->whereNull('rr.shopify_redirect_id')
            ->where('page_rank.store_id', $storeId)
            ->chunk($limit, $callback);
    }

    public function getProductRedirect()
    {

    }
}
