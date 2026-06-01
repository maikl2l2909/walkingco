<?php

namespace App\Console\Commands\Redirects;

use App\Models\PageRank;
use App\Models\ProductRedirect;
use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\Logger;
use App\Services\RedirectSearch;
use Illuminate\Console\Command;

class RedirectsResolveUrls extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redirects:resolve-urls {--limit=} {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Resolve redirects for urls.';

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
     * @param RedirectSearch $search
     * @param Logger         $log
     */
    public function handle(RedirectSearch $search, Logger $log)
    {
        $this->info('Resolving redirects for static url is started.');
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        if(!$store)
            return $this->error('Store not found');

        PageRank::getChunkedPagesRank(function ($pages) use ($search, $log, $store) {
            foreach ($pages as $page) {
                try {
                    ResolvedRedirect::resolveRedirect($page->page, $search, $store);
                } catch (\Exception $exception) {
                    $log->error('Static redirects failed', [
                        'Error message' => $exception->getMessage(),
                    ]);
                }
            }
        }, $store->id, $this->option('limit') ?? 500);

        $this->info('Resolving redirects for static url is finished.');
    }
}
