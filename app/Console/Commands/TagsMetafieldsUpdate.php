<?php

namespace App\Console\Commands;

use App\Models\ShopifyStore;
use App\Services\StringUtils;
use Illuminate\Console\Command;
use App\Services\Logger\Shopify as Logger;
use Els\Shopify\Api;

class TagsMetafieldsUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tags-metafields:update {--domain=}';

    private $api;

    private $log;

    private const COMPANY_ID = 1;

    private const TAGS_GROUPS = [
        'category',
        'sub-category',
        'brand',
        'gender',
        'style',
        'good-for',
        'heel-height',
        'boot-height',
        'foot-condition'
    ];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update tags and vendors metafields for collection-twc-shoes template';

    /**
     * Create a new command instance.
     * @param Api $api
     * @param Logger $log
     * @return void
     */
    public function __construct(Api $api, Logger $log)
    {
        parent::__construct();
        $this->api = $api;
        $this->log = $log;
    }

    /**
     * Execute the console command.
     * @param StringUtils $stUtils
     * @param Api $api
     * @return mixed
     */
    public function handle(StringUtils $stUtils, Api $api)
    {
        try {
            $store = ShopifyStore::where('myshopify_domain', $this->option('domain'))->first();
            $api->setCredentials($store->myshopify_domain, $store->getToken());
            $tagsMetafields = [];
            $vendorsMetafields = [];
            $companyId = self::COMPANY_ID;
            $tagsGroups = self::TAGS_GROUPS;
            $api->eachPage('products', function ($products) use ($api, $stUtils, $companyId, $tagsGroups, &$page, &$vendorsMetafields, &$tagsMetafields) {
                $page++;
                foreach ($products as $product) {
                    $vendorKey = $stUtils->slugify($product->vendor);
                    $vendorsMetafields[$vendorKey] = $product->vendor;
                    $tags = explode(',', $product->tags);
                    foreach ($tags as $tag) {
                        try {
                            $tag = trim($tag);
                            if (strpos($tag, '__') === 0 || strpos($tag, 'zz') === 0 || $tag === '') {
                                continue;
                            }

                            $tagParts = explode('_', $tag);
                            $group = $stUtils->slugify($tagParts[0]);
                            if(in_array($group, $tagsGroups)) {
                                $tagsMetafields[$group][$stUtils->slugify($tagParts[1])] = $tagParts[1];
                            }
                        } catch (\Exception $exception) {
                            $this->log->error("Update of metafield's tags failed.", [
                                'Error message' => $exception->getMessage()
                            ]);
                        }
                    }
                }
            }, ['fields' => 'id,tags,vendor']);

            if(!empty($tagsMetafields)) {
                $api->post('metafields', [
                    'metafield' => [
                        'key'        => 'tags',
                        'namespace'  => 'twc',
                        'value_type' => 'json_string',
                        'value'      => json_encode($tagsMetafields),
                    ],
                ]);
            }

            if(!empty($vendorsMetafields)) {
                $api->post('metafields', [
                    'metafield' => [
                        'key'        => 'vendors',
                        'namespace'  => 'twc',
                        'value_type' => 'json_string',
                        'value'      => json_encode($vendorsMetafields),
                    ],
                ]);
            }
        } catch (\Exception $exception) {
            $this->log->error('Tags metafields update failed.', [
                'Error message' => $exception->getMessage()
            ]);
        }
    }
}
