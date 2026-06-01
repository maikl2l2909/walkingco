<?php

namespace App\Console;

use App\Helpers\Command;
use App\Models\DropshipInventory;
use App\Models\InventoryQuantity;
use App\Models\ShopifyStore;
use Busatlic\ScheduleMonitor\MonitorsSchedule;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    use MonitorsSchedule;
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('calendar-sales:update')->dailyAt('09:30');
        $schedule->command('inventory:import --update=1')->dailyAt('8:45');
        $schedule->command('shiphero:create-products')->dailyAt('09:00');
        $schedule->command('shiphero:inventory-push')->dailyAt('09:00');
        $schedule->command('dropship-inventory:import')->dailyAt('21:04');
        $schedule->command('ed-ds:fill')->dailyAt('22:00');
        $schedule->command('inventory:import --update=1')->dailyAt('21:05');
        $schedule->command('inventory:import --update=1 --file=INVBDTN.txt')->dailyAt('21:08');
        $schedule->command('products-availability:update')->dailyAt('21:15');
        $schedule->command('inventory:create-snapshot')->cron('18 9,21 * * *');
        $schedule->command('shiphero:dropship-inventory-push --optional --period=all')->dailyAt('23:20');
        $schedule->command('inventory-snapshot:generate')->twiceDaily(6, 18);
        $schedule->command('gglobal:import-inventory-snapshot')->hourly();
        $schedule->command('shiphero:inventory-snapshot-check-status')->everyThirtyMinutes();
        $schedule->command('shiphero:inventory-push')->dailyAt('09:40');
        $schedule->command('shiphero:inventory-push')->dailyAt('18:40');

        $schedule->command('products:fill-in-tags')->dailyAt('22:00');
        $schedule->command('shiphero:create-products')->dailyAt('22:15');

        $schedule->command('variants:policy-update --domain=the-bigdog.myshopify.com')->hourly();

        $schedule->command('images:import images.zip')->dailyAt('23:30');

        $schedule->command('backup:run --only-db --disable-notifications')->daily();
        $schedule->command('master-product-quantities:update')->cron('15 9/12 * * *');
        $schedule->command('brand-collections:upload')->dailyAt('02:30');
        $schedule->command('backup:clean')->daily();

        $schedule->command('shiphero:check-sync-status')->hourly();

        $schedule->command('inventory-files:delete')->daily();
        $schedule->command('channel-advisor-feed:create --submit_to_ftp')->dailyAt('22:00');
        $schedule->command('channel-advisor-feed:create --submit_to_ftp --inventory')->dailyAt('22:15');
        $schedule->command('cj-products-feed:create --domain=walkingco.myshopify.com')->dailyAt('22:50');

        $schedule->command('products-margin:calculate --domain=walkingco.myshopify.com')->dailyAt('01:00');
        $schedule->command('products-margin:calculate --domain=footsmart-twc.myshopify.com')->dailyAt('02:00');

        $schedule->command('addons:bind')->hourlyAt(30)->withoutOverlapping();
        $schedule->command('metafields:update')->hourlyAt(50);

        $stores = ShopifyStore::getAllEnabled();
        if(count($stores)){
            foreach ($stores as $store){
                $schedule->command('variants:update-prices --period=16 --domain='.$store->myshopify_domain)->runInBackground()->dailyAt('13:15');
                $schedule->command('variants:update-prices --period=8 --domain='.$store->myshopify_domain)->runInBackground()->dailyAt('21:15');

                $schedule->command('metafields:sync --domain='.$store->myshopify_domain)->hourlyAt(10)->runInBackground();
                $schedule->command('products:sync --domain='.$store->myshopify_domain)->hourly()->withoutOverlapping();
                $schedule->command('tags-metafields:update --domain='.$store->myshopify_domain)->daily();

                $schedule->command('collection-redirects:index --domain='.$store->myshopify_domain)->dailyAt('04:00');
                $schedule->command('redirects:resolve --domain='.$store->myshopify_domain)->runInBackground()->dailyAt('04:30');

                if (strpos($store->myshopify_domain, 'walkingco') !== false || strpos($store->myshopify_domain, 'footsmart') !== false) {
                    $threads = config('app.inventory_levels_push_threads');
                    for ($i = 1; $i <= $threads; $i++) {
                        $schedule->command("products:toggle-taxable --domain={$store->myshopify_domain} --token-number={$i} --threads-number={$threads}")
                            ->runInBackground()
                            ->cron('1 21 18 2 *');
                        $schedule->command("products:toggle-taxable --enable --domain={$store->myshopify_domain} --token-number={$i} --threads-number={$threads}")
                            ->runInBackground()
                            ->cron('59 23 21 2 *');
                    }
                }

                $schedule->command('collections:sync --period=daily --domain='.$store->myshopify_domain)->everyThirtyMinutes();
                $schedule->command('store-products:update-revenue --domain='.$store->myshopify_domain)->dailyAt('04:00');

                $schedule->command('reviews:sync --domain='.$store->myshopify_domain)->hourly();
            }
        }

        //$this->startInventorySync($schedule);

        //$this->monitor($schedule);
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }

    protected function startInventorySync(Schedule $schedule)
    {
        $allowedTimeDiff = config('app.allowed_time_diff_inventory_sync');
        $threads = config('app.inventory_levels_push_threads');
        if (InventoryQuantity::isUpdatedAfter($allowedTimeDiff) &&
            DropshipInventory::isUpdatedAfter($allowedTimeDiff)
        ) {
            $stores = ShopifyStore::getAll();
            /** @var ShopifyStore $store */
            foreach ($stores as $store) {
                for ($i = 1; $i <= $threads; $i++) {
                    $schedule->command("inventory-levels:push --domain={$store->getShopifyDomain()} --api-number={$i} --threads-number={$threads} --thread={$i}")
                        ->runInBackground()
                        ->dailyAt('23:30');
                }

                if($store->hasRetailLocation()){
                    for ($i = 1; $i <= $threads; $i++) {
                        $schedule->command("inventory-levels:push-retail --domain={$store->getShopifyDomain()} --api-number={$i} --threads-number={$threads} --thread={$i}")
                            ->runInBackground()
                            ->dailyAt('23:30');
                    }
                }

            }
        }
    }
}
