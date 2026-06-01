<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GGItem extends Model
{
    protected static $unguarded = true;
    protected $table = 'gg_items';

    public static function getBySku(string $sku)
    {
        return self::query()
            ->where('sku', $sku)
            ->first();
    }
}