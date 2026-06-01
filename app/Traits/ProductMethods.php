<?php
/**
 * Created by PhpStorm.
 * User: user
 * Date: 13.11.19
 * Time: 16.52
 */

namespace App\Traits;


trait ProductMethods
{
    public static function chunkedUpdateDependentTags($itemId, Callable $callback)
    {
        return self::prepareQuery($itemId)->chunk(500, $callback);
    }

    public static function getAffectedProductsAmount($itemId)
    {
        return self::prepareQuery($itemId)->distinct()->count();
    }
}