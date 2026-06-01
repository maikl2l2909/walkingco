<?php

namespace App\Console\Commands\Redirects;

use App\Models\ShopifyStore;
use App\Models\Tag;
use App\Services\RedirectSearch;
use Els\Shopify\Api;
use Illuminate\Console\Command;

class CollectionRedirectsIndex extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'collection-redirects:index {--domain=} ';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function handle(Api $api, RedirectSearch $search)
    {
        $shop = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $api->setCredentials($shop->myshopify_domain, $shop->getToken());

        $collections = array_merge(
            $this->getCollectionHandles($api->get('smart_collections',['limit'=>250,'fields'=>'id,handle'])),
            $this->getCollectionHandles($api->get('custom_collections',['limit'=>250,'fields'=>'id,handle']))
        );
        $search->indexCollections($shop->id, $collections);

        $allTags = Tag::getAllTagsForIndex();
        $search->indexTags($shop->id, $allTags);
    }

    private function getCollectionHandles(array $collections = [])
    {
        $res = [];
        foreach ($collections as $collection){
            $res[] = ['handle' => $collection->handle];
        }
        return $res;
    }
}
