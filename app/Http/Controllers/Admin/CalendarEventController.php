<?php

namespace App\Http\Controllers\Admin;

use App\Models\CalendarEvent;
use App\Models\CalendarSale;
use App\Models\ShopifyStore;
use App\Models\Vendor;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CalendarEventController extends CrudController
{
    private $store;

    public function __construct()
    {
        $this->store = ShopifyStore::select('id')->where('enabled', '=', true)->first();
    }

    public function calendarEventsList(Request $request)
    {
        $params = $request->all()['params'];
        $date = new Carbon($params['date']);
        if ($params['vendorId'] || $params['storeId']) {
            $storeId = $params['storeId'] ?: $this->store->id;
            $calendarEvents = CalendarEvent::getByVendorIdStoreId($params['vendorId'], $storeId, $date)->toArray();
        } else {
            $calendarEvents = CalendarEvent::select(['calendar_events.id', 'start', 'title', 'store_id'])
                ->with(['vendors' => function ($query) {
                    $query->select('vendors.id', 'brand_name');
                }])
                ->orWhere(function ($q) use ($date) {
                    $q->where('store_id', '=', $this->store->id)
                        ->where('start', '>', (new Carbon($date))->startOfMonth()->subDays(5)->format('Y-m-d'))
                        ->where('start', '<', (new Carbon($date))->endOfMonth()->addDays(5)->format('Y-m-d'));
                })
                ->orWhere(function ($q) use ($date) {
                    $q->where('store_id', '=', $this->store->id)
                        ->where('start', '>', (new Carbon($date))->startOfMonth()->subYear()->subDays(5)->format('Y-m-d'))
                        ->where('start', '<', (new Carbon($date))->endOfMonth()->subYear()->addDays(5)->format('Y-m-d'));
                })
                ->get()
                ->toArray();
        }

        return response()->json($calendarEvents);
    }

    public function calendarSales(Request $request)
    {
        $params = $request->all()['params'];
        $date = new Carbon($params['date']);
        $storeId = $params['storeId'] ?: $this->store->id;
        $calendarSales = CalendarSale::select(['id', 'date', 'sales_value'])
            ->orWhere(function ($q) use ($date, $storeId) {
                $q->where('store_id', '=', $storeId)
                    ->where('date', '>', (new Carbon($date))->startOfMonth()->subDays(5)->format('Y-m-d'))
                    ->where('date', '<', (new Carbon($date))->endOfMonth()->addDays(5)->format('Y-m-d'));
            })
            ->orWhere(function ($q) use ($date, $storeId) {
                $q->where('store_id', '=', $storeId)
                    ->where('date', '>', (new Carbon($date))->startOfMonth()->subYear()->subDays(5)->format('Y-m-d'))
                    ->where('date', '<', (new Carbon($date))->endOfMonth()->subYear()->addDays(5)->format('Y-m-d'));
            })
            ->orWhere(function ($q) use ($date, $storeId) {
                $q->where('store_id', '=', $storeId)
                    ->where('date', '>', (new Carbon($date))->startOfMonth()->subYears(2)->subDays(5)->format('Y-m-d'))
                    ->where('date', '<', (new Carbon($date))->endOfMonth()->subYears(2)->addDays(5)->format('Y-m-d'));
            })
            ->get()
            ->toArray();
        return response()->json($calendarSales);
    }

    public function updateEvent(Request $request)
    {
        $this->validate($request, [
            'title' => 'required|max:255',
            'start' => 'required',
            'store_id' => 'required',
        ]);

        $calendarEvent = tap(CalendarEvent::where(['id' => $request->id]))
            ->update([
                'start' => $request->start,
                'title' => $request->title,
                'store_id' => $request->store_id,
                'updated_at' => Carbon::now(),
            ])
            ->first();
        $calendarEvent->vendors()->sync($request->vendor_id);

        return response()->json($calendarEvent);
    }

    public function createEvent(Request $request)
    {
        $this->validate($request, [
            'title' => 'required|max:255',
            'start' => 'required',
            'store_id' => 'required',
        ]);

        $calendarEvent = new CalendarEvent();
        $calendarEvent->start = $request->start;
        $calendarEvent->title = $request->title;
        $calendarEvent->store_id = $request->store_id;
        $calendarEvent->save();

        if (!$calendarEvent) {
            return 'Event is not created';
        }

        $calendarEvent->vendors()->attach($request->vendor_id);

        return response()->json([
            'message' => 'Event created',
        ]);
    }

    public function deleteEvent($id)
    {
        $calendarEvent = CalendarEvent::find($id);
        $calendarEvent->delete();
    }

    public function brandList(Request $request)
    {
        $params = $request->all()['params'];
        $storeId = $params['storeId'] ?: $this->store->id;
        $store = ShopifyStore::find($storeId);
        return Vendor::selectRaw('id, brand_name')
            ->orderBy('brand_name')
            ->where('company_id', $store->company_id)
            ->get()
            ->map(function ($brand) {
                return [
                    'value' => $brand->id,
                    'label' => $brand->brand_name
                ];
            })->toArray();
    }

    public function storeList()
    {
        return ShopifyStore::selectRaw('id, name')->where('enabled', '=', true)
            ->get()
            ->map(function ($brand) {
                return [
                    'value' => $brand->id,
                    'label' => $brand->name
                ];
            })->toArray();
    }
}
