<?php

namespace App\Console\Commands;

use App\Models\CalendarSale;
use App\Models\ShopifyStore;
use App\Services\Calendar\CalendarInterface;
use App\Services\Logger\CalendarSales as Log;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CalendarSalesUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'calendar-sales:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update calendar sales table.';

    private $sales;

    /**
     * Create a new command instance.
     *
     */
    public function __construct(CalendarInterface $sales)
    {
        parent::__construct();
        $this->sales = $sales;
    }

    public function handle(Log $log)
    {
        try {
            $log->info('Calendar sales import started');
            $sales = $this->sales->getCalendarSales();
            if (!$sales || empty($sales)) {
                $log->error('Sales not received');
                return;
            }
            $shopifyStores = ShopifyStore::getAll()->pluck('short_name', 'id')->toArray();
            $sales = $sales->data;
            foreach ($sales as $sale) {
                if (Carbon::now()->format('Y-m-d') == $sale->date) continue;
                CalendarSale::updateOrCreate([
                    'store_id' => array_search($sale->site_name, $shopifyStores),
                    'date' => $sale->date,
                ], [
                    'store_id' => array_search($sale->site_name, $shopifyStores),
                    'date' => $sale->date,
                    'sales_value' => $sale->sum
                ]);
            }
        } catch (\Exception $e) {
            $log->error($e->getTraceAsString());
            $log->error('Calendar sales update failed: ' . $e->getMessage());
        }
    }
}
