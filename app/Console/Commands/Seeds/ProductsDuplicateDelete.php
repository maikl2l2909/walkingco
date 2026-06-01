<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Services\Logger\FootsmartDuplicates as FsLogger;
use App\Services\Logger\Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ProductsDuplicateDelete extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:delete-duplicate {--domain=} {--api-number=} {--threads-number=1} {--thread=1} {--from=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete duplicate products';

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
     * @param Api      $api
     * @param Logger   $log
     * @param FsLogger $fsLog
     *
     * @throws \Exception
     */
    public function handle(Api $api, Logger $log, FsLogger $fsLog)
    {
        $this->info('Delete duplicate products is started');

        $response = $this->askWithCompletion('Are you sure? (yes)', ['yes']);
        if (strtolower($response) !== 'yes') {
            $this->info('Command aborted');
            return;
        }

        if (strpos($this->option('domain'), 'footsmart') !== false) {
            $log = $fsLog;
        }

        $fromDate = $this->option('from') ?? '2020-08-21T00:00:00';

        $thread = is_numeric($this->option('thread')) ? $this->option('thread') - 1 : $this->option('thread');
        $threadsNumber = $this->option('threads-number');

        if (empty($threadsNumber) || $thread === null) {
            $this->info('threads-number and thread options are required. Command aborted.');

            return;
        }

        if ($thread < 0 || $thread > $threadsNumber) {
            $this->info('thread options should be in range from 1 to --threads-number. Command aborted.');

            return;
        }

        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $api->setCredentials($store->getShopifyDomain(), $store->getToken($this->option('api-number')));

        $api->eachPage('products', function($products) use ($api, $thread, $fromDate, $threadsNumber, $log) {
            foreach ($products as $product) {
                try {
                    if ( $product->created_at < $fromDate) {
                        continue;
                    }

                    $matches = [];
                    preg_match('/(-\d{1,3})$/', $product->handle, $matches);
                    if (!empty($matches)) {
                        if ($product->id % $threadsNumber === $thread) {
                            $api->delete('products/'.$product->id);
                            $log->info('Duplicate product deleted', [
                                'shopify_id' => $product->id,
                                'handle' => $product->handle,
                            ]);
                        }
                    } else {
                        $log->info('Main product', [
                            'shopify_id' => $product->id,
                            'handle' => $product->handle,
                        ]);
                    }
                } catch (\Exception $exception) {
                    $log->info('Delete duplicate is failed');
                }
            }

        }, ['fields'=>'id,handle,title,created_at', 'created_at_min' => $fromDate, 'since_id' => 0]);

        $this->info('Delete duplicate products is finished');
    }
}
