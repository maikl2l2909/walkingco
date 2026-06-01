<?php

namespace App\Console\Commands\Redirects;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\Redirects as Logger;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class RedirectsUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redirects:update {--domain=} {--api_number=} {--threads_number=} {--thread=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update redirects on the store. Replace + to %20';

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
     * @param Logger $logger
     */
    public function handle(Api $api, Logger $logger)
    {
        $this->info('Update redirects is started');

        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        if ( ! $store) {
            $this->showError('Domain is mandatory', $logger);
            return;
        }

        $thread        = is_numeric($this->option('thread')) ? $this->option('thread') - 1 : $this->option('thread');
        $threadsNumber = $this->option('threads_number');

        if (empty($threadsNumber) || $thread === null) {
            $this->showError('threads-number and thread options are required. Command aborted.', $logger);
            return;
        }

        if ($thread < 0 || $thread > $threadsNumber) {
            $this->showError('thread options should be in range from 1 to --threads-number. Command aborted.', $logger);
            return;
        }

        try {
            $apiNumber = $this->option('api_number');
            $api->setCredentials($store->myshopify_domain, $store->getToken($apiNumber));

            $chunkGroup = 0;
            $api->eachPage('redirects', function($redirects) use (
                $api,
                $store,
                &$chunkGroup,
                $threadsNumber,
                $thread,
                $logger
            ) {
                $chunkGroup++;
                $updated = 0;
                $shopifyRedirects = [];
                foreach ($redirects as $redirect) {
                    if ($redirect->id % $threadsNumber === $thread) {
                        if (strpos($redirect->target, '+') !== false) {
                            $shopifyRedirects[] = $redirect->id;
                        }
                    }
                }

                if ( ! empty($shopifyRedirects)) {
                    $resolvedRedirects = ResolvedRedirect::getShopifyRedirectsByIds($store->id, $shopifyRedirects);

                    foreach ($resolvedRedirects as $redirect) {
                        try {
                            $api->put("redirects/{$redirect->shopify_redirect_id}", [
                                'redirect' => [
                                    'id' => $redirect->shopify_redirect_id,
                                    'target' => $redirect->to
                                ]
                            ]);
                            $updated++;
                        } catch (\Exception $exception) {
                            $logger->error('Update of redirect is failed', [
                                'Shopify redirect id' => $redirect->shopify_redirect_id,
                                'Error message' => $exception->getMessage()
                            ]);
                        }
                    }
                }
                $logger->info('Update redirects chunked group: '.$chunkGroup.', updated: '.$updated);
            }, ['fields' => 'id,target']);
        } catch (\Exception $exception) {
            $logger->error('Update redirects was failed', [
                'Error message' => $exception->getMessage()
            ]);
        }

        $this->info('Update redirects is finished');
    }
    private function showError($message, Logger $log)
    {
        $this->error(str_repeat(' ', strlen($message)));
        $this->error($message);
        $this->error(str_repeat(' ', strlen($message)));
        $log->error($message);
    }
}
