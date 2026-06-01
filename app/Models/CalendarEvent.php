<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    protected $table = 'calendar_events';

    public static function getByVendorIdStoreId($vendorId, $storeId, $date)
    {
        $query = self::query()
            ->select(['ce.id', 'ce.start', 'ce.title', 'ce.store_id'])
            ->from('calendar_events as ce');
            if ($vendorId) {
                $query
                    ->leftJoin('calendar_event_vendor as cev', 'cev.calendar_event_id', '=', 'ce.id')
                    ->leftJoin('vendors as v', 'v.id', '=', 'cev.vendor_id')
                    ->where('v.id', '=', $vendorId)
                    ->with(['vendors' => function ($query) {
                        $query->select('vendors.id', 'brand_name');
                    }]);
            }
            if ($storeId) {
                $query
                    ->leftJoin('shopify_stores as ss', 'ss.id', '=', 'ce.store_id')
                    ->where('ss.id', '=', $storeId)
                    ->with(['vendors' => function ($query) {
                        $query->select('vendors.id', 'brand_name');
                    }]);
            }
            $query->where(function ($q) use ($date, $storeId) {
                $q->orWhere(function ($q1) use ($date, $storeId) {
                    $q1->where('start', '>', (new Carbon($date))->startOfMonth()->subDays(5)->format('Y-m-d'))
                        ->where('start', '<', (new Carbon($date))->endOfMonth()->addDays(5)->format('Y-m-d'));
                })
                    ->orWhere(function ($q2) use ($date, $storeId) {
                        $q2->where('start', '>', (new Carbon($date))->startOfMonth()->subYear()->subDays(5)->format('Y-m-d'))
                            ->where('start', '<', (new Carbon($date))->endOfMonth()->subYear()->addDays(5)->format('Y-m-d'));
                    });
            });
            return $query->get();
    }

    public function vendors()
    {
        return $this->belongsToMany(
            Vendor::class,
            'calendar_event_vendor',
            'calendar_event_id',
            'vendor_id'
        );
    }

}
