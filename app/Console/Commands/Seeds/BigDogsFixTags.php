<?php

namespace App\Console\Commands\Seeds;

use App\Models\ShopifyStore;
use App\Services\Csv;
use App\Services\Logger\ProductTags as Logger;
use Els\Shopify\Api;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;

class BigDogsFixTags extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bd-tags:fix {--file=} {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix broken tags for big dogs products';

    private $ids = [
        1683679313975,
    1683803930679,
    1683801342007,
    1683676725303,
    1683771818039,
    1683771785271,
    1683810648119,
    1683811041335,
    1683811139639,
    1683797770295,
    1683797606455,
    1683689635895,
    1683798130743,
    1683798097975,
    1683684786231,
    1683664207927,
    1683768705079,
    1683791970359,
    1683668762679,
    1683678658615,
    1683675611191,
    1683684720695,
    1683817103415,
    1683684098103,
    1683797573687,
    1683808682039,
    1683676332087,
    1683754221623,
    1683742752823,
    1683786072119,
    4467775635511,
    1683734265911,
    1683678691383,
    1683679346743,
    1683679903799,
    1683713523767,
    1683666665527,
    4467773997111,
    1683765035063,
    1683667779639,
    1683817234487,
    1683766116407,
    1683749470263,
    1683766149175,
    1683763298359,
    1683671711799,
    1683699302455,
    1683717488695,
    4320268484663,
    1683752058935,
    1683713916983,
    1683818184759,
    4323037052983,
    4323078537271,
    1683808649271,
    1683802259511,
    1683791642679,
    1683732758583,
    1683716931639,
    1683681640503,
    1683788464183,
    1683795050551,
    1683775324215,
    1683760906295,
    1683808714807,
    1683794821175,
    4335355134007,
    1683672530999,
    1683694157879,
    4308146946103,
    4320631717943,
    1683783516215,
    1683789283383,
    1683681574967,
    1683798163511,
    4458885906487,
    1683755696183,
    1683802357815,
    1683788234807,
    1683768868919,
    1683741704247,
    1683716014135,
    4309130641463,
    1683703496759,
    4322903621687,
    4322904899639,
    1683760939063,
    1683714998327,
    1683760709687,
    1683768148023,
    1683767853111,
    1683679838263,
    4465473552439,
    1683678920759,
    1683768901687,
    1683769196599,
    1683674529847,
    1683683999799,
    1683669352503,
    1683671416887,
    1683668992055,
    1683775225911,
    1683775619127,
    4467774554167,
    1683713490999,
    1683676823607,
    1683771392055,
    1683675742263,
    1683772833847,
    1683798687799,
    1683731742775,
    4322918268983,
    4322915287095,
    1683663290423,
    1683774308407,
    4309279670327,
    4309267480631,
    1683714768951,
    1683796557879,
    1683796623415,
    1683667124279,
    1683734986807,
    1683735019575,
    1683800948791,
    4320652165175,
    1683698614327,
    4322979676215,
    4322909716535,
    1683670564919,
    1683716046903,
    1683803996215,
    1683817300023,
    1683791511607,
    1683712770103,
    4322847129655,
    4322845196343,
    1683672367159,
    1683795116087,
    1683754909751,
    1683693895735,
    1683773358135,
    1683680264247,
    1683680460855,
    1683810287671,
    1683674726455,
    1683805372471,
    1683716276279,
    1683758284855,
    1683765821495,
    1683786661943,
    1683770441783,
    1683679477815,
    1683782303799,
    1683666501687,
    1683801866295,
    1683757531191,
    4323008020535,
    4323005333559,
    1683699335223,
    1683802292279,
    1683742720055,
    1683778732087,
    1683685703735,
    1683681181751,
    1683786760247,
    4337482760247,
    4335384297527,
    4337471914039,
    1683766640695,
    1683788857399,
    1683778666551,
    4551664042039,
    4551667089463,
    1683663257655,
    1683769229367,
    1683676364855,
    1683755728951,
    1683757858871,
    1683772047415,
    1683684393015,
    1683684327479,
    1683786170423,
    1683777388599,
    1683791937591,
    1683742228535,
    1683802587191,
    1683802554423,
    1683769393207,
    1683769032759,
    1683677904951,
    1683799113783,
    1683799081015,
    1683664044087,
    1683788365879,
    1683817070647,
    1683817332791,
    1683807109175,
    1683782729783,
    1683667386423,
    1683760676919,
    1683737280567,
    1683775029303,
    1683788431415,
    1683781058615,
    4310930554935,
    1683743408183,
    1683694682167,
    1683785547831,
    1683669942327,
    1683686031415,
];
    /** @var Api */
    private $api;
    /** @var Logger */
    private $log;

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
     * @param Csv        $csv
     * @param Api        $api
     * @param Repository $config
     * @param Logger     $log
     *
     * @return mixed
     * @throws \League\Csv\Exception
     */
    public function handle(Csv $csv, Api $api, Repository $config, Logger $log)
    {
        $this->info('Command is running...');

        $this->api = $api;
        $this->log = $log;

        /** @var ShopifyStore $store */
        $store = ShopifyStore::getByShopifyDomain($this->option('domain'));
        $api->setCredentials($store->getShopifyDomain(), $store->getToken());
        $shopifyProducts = $api->get('/products', [
            'fields' => 'id,handle,tags',
            'ids' => implode(',', $this->ids),
            'limit' => 250,
        ]);

        $shopifyProducts = collect($shopifyProducts)->pluck('id', 'handle')->toArray();
var_dump($shopifyProducts);
        $uploadPath = $config->get('app.inventory_upload_path');
        $fileName = $this->option('file');
        $path = $uploadPath.DIRECTORY_SEPARATOR.$fileName;
        $csv->initReader($path);
        $numberOfUpdated = 0;

        $csv->read(function ($rows) use (&$numberOfUpdated, $shopifyProducts) {
            foreach ($rows->getRecords() as $item) {
                try {
                    if (empty($item['Title']) && empty($item['Vendor'])) {
                        continue;
                    }

                    if (!key_exists($item['Handle'], $shopifyProducts)) {
                        continue;
                    }

                    $tags = $this->fixTags($item['Tags']);
                    $productId = $shopifyProducts[$item['Handle']];
                    $this->api->put("products/{$productId}", [
                        'product' => [
                            'id' => $productId,
                            'tags' => $tags,
                        ],
                    ]);
                    $numberOfUpdated++;
                    $this->log->info('Product updated', [
                        'shopify id' => $productId,
                    ]);
                } catch (\Exception $exception) {
                	$this->log->error($exception->getMessage());
                }
            }
        });

        $this->log->info('There are ' . $numberOfUpdated . ' products updated');

        $this->info('Command is finished');
    }

    private function fixTags($tags)
    {
        $tagsArr = explode(',', $tags);
        foreach ($tagsArr as &$tag) {
            if (trim(strtolower($tag)) === 'gender_mens') {
                $tag = "gender_men's";
                continue;
            }

            if (trim(strtolower($tag)) === 'gender_womens') {
                $tag = "gender_women's";
            }
        }

        return implode(',', $tagsArr);
    }
}
