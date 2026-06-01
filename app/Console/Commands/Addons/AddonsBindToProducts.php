<?php

namespace App\Console\Commands\Addons;

use App\Models\AddonGroup;
use App\Models\Product;
use App\Models\VariantUpsells;
use App\Services\Logger\Addons as Logger;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AddonsBindToProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'addons:bind {--group_id=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bind add on to target products. Set prices to add ons.';
    /**
     * @var Logger
     */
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
     * @param Logger $log
     *
     */
    public function handle(Logger $log)
    {
        $this->info('Binding add ons is started.');
        $this->log = $log;

        try {
            $groupIds = $this->option('group_id')
                ? [$this->option('group_id')]
                : AddonGroup::query()->select('id')->get()->pluck('id')->toArray();

            foreach ($groupIds as $groupId) {
                $this->handleAddons($groupId);
            }

        } catch (\Exception $exception) {
        	$log->error('Binding add ons failed', [
        	    'error' => $exception->getMessage()
            ]);
        }

        $this->info('Binding add ons is finished.');
    }

    private function getUpsellRow($groupId, array $data) : array
    {
        return [
            'addon_group_id' => $groupId,
            'product_sku' => $data['sku'],
            'addon_sku' => $data['addon_sku'],
            'price' => $this->getAddonPrice($data['addon_name']) ?? $data['original_price'],
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }

    private function getAddonPrice(string $name) : ?int
    {
        if (stripos($name, 'premium') !== false) {
            return 30;
        } else if (stripos($name, 'max ') !== false) {
            return 25;
        } else if (stripos($name, 'core') !== false) {
            return 0;
        }

        return null;
    }

    /**
     * @param $groupId
     */
    private function handleAddons($groupId) : void
    {
        VariantUpsells::where('addon_group_id', $groupId)->delete();
        $variantsWithAddons = Product::getRelatedAddons($groupId);
        $chunkedAddons = $variantsWithAddons->groupBy('sku')->chunk(100)->toArray();

        foreach ($chunkedAddons as $groupedAddonsByTarget) {
            $variantUpsells = [];
            foreach ($groupedAddonsByTarget as $group) {
                foreach ($group as $item) {
                    if (empty($item['addon_sku']) || (($item['addon_required'] || $item['size_matched'] == 0) && $item['size_id'] !== $item['addon_size_id'])) {
                        continue;
                    }
                    $variantUpsells[] = $this->getUpsellRow($groupId, $item);
                }
            }
            VariantUpsells::query()
                ->insert($variantUpsells);
        }
    }
}
