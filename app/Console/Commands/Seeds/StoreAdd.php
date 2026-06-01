<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class StoreAdd extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'store:add {shopifyDomain} {token} {--name=} {--domain=}';

    /**
     * The console command description.
     * {--token=}
     * @var string
     */
    protected $description = 'Add new shopify store';

    private $shopifyStore;

    /**
     * Create a new command instance.
     *
     * @param ShopifyStore $shopifyStore
     */
    public function __construct(ShopifyStore $shopifyStore)
    {
        parent::__construct();
        $this->shopifyStore = $shopifyStore;
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $shopifyDomain = $this->argument('shopifyDomain');
        $token = $this->argument('token');

        if (count($this->shopifyStore->where('myshopify_domain', $shopifyDomain)->get())) {
            Log::info('Store is already exist');
            return;
        }

        $this->shopifyStore->token = $token;
        $this->shopifyStore->myshopify_domain = $shopifyDomain;
        $this->shopifyStore->name = $this->option('name') ?? null;
        $this->shopifyStore->domain = $this->option('domain') ?? null;
        $this->shopifyStore->save();
    }
}
