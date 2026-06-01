<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use Illuminate\Console\Command;

class AddTokensToStore extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tokens:add {--domain=} {--token1=} {--token2=} {--token3=} {--token4=} {--token5=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add tokens to store';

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
     */
    public function handle()
    {
        /** @var ShopifyStore $store */
        $store          = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $store->token_1 = $store->getEncryptedToken($this->option('token1'));
        $store->token_2 = $store->getEncryptedToken($this->option('token2'));
        $store->token_3 = $store->getEncryptedToken($this->option('token3'));
        $store->token_4 = $store->getEncryptedToken($this->option('token4'));
        $store->token_5 = $store->getEncryptedToken($this->option('token5'));
        $store->save();
    }
}
