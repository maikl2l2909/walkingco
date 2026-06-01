<?php

namespace App\Console\Commands\Redirects;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\Logger;
use Carbon\Carbon;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class RedirectsMap extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redirects:map {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Map redirects';


    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @param Api    $api
     * @param Logger $log
     */
    public function handle(Api $api, Logger $log)
    {
        $this->info('Mapping redirects is started');

        $shop = ShopifyStore::where('myshopify_domain', $this->option('domain'))->enabled()->first();

        if ( ! $shop) {
            $this->error('There in no shop for mapping redirects.');
        }

        $api->setCredentials($shop->myshopify_domain, $shop->getToken());

        $api->eachPage('redirects', function ($redirects) use ($shop, $log) {
            foreach ($redirects as $redirect) {
                try {
                    ResolvedRedirect::updateOrCreate(['from' => $redirect->path, 'store_id' => $shop->id], [
                        'to'                  => $redirect->target,
                        'shopify_redirect_id' => $redirect->id,
                        'updated_at'          => Carbon::now(),
                    ]);
                } catch (\Exception $exception) {
                    $log->error('Map redirect failed', [
                        'shopify_redirect_id' => $redirect->id,
                        'Error message'       => $exception->getMessage(),
                    ]);
                }
            }
        }, ['fields' => 'id,path,target']);

        $this->info('Mapping redirects is finished');
    }
}
