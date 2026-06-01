<?php

namespace App\Models;

use Carbon\Carbon;

trait QuantityTrait {

    public static function isUpdatedAfter($hours)
    {
        $expiredData = (Carbon::now())->subHours($hours)->toDateTimeString();
        $item = self::select('updated_at')
            ->where('updated_at', '>', $expiredData)
            ->first();

        if (empty($item)) {
            return false;
        }

        return true;
    }
}