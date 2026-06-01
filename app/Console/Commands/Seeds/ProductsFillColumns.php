<?php

namespace App\Console\Commands\Seeds;

use App\Models\Product;
use App\Models\Variant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductsFillColumns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:fill-columns';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill in new columns (clsvenstyclr and clsvensty)';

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
        $this->info('Filling columns is started');

//        $this->fillIpColumns();
        $this->fillNormalizedColumns();

        $this->info('Filling columns is finished');
    }

    private function padLeft($value, $length, $padValue)
    {
        return str_pad($value, $length, $padValue, STR_PAD_LEFT);
    }

    private function fillIpColumns()
    {
        DB::statement('update master_products set ip_clsvenstyclr = clsvenstyclr, ip_clsvensty = clsvensty;');
        DB::statement('update products set ip_clsvenstyclr = clsvenstyclr, ip_clsvensty = clsvensty;');
    }

    private function fillNormalizedColumns()
    {
       $this->fillProductsNormalizedColumns();
       $this->fillVariantsNormalizedColumns();
    }

    private function fillProductsNormalizedColumns()
    {
        $products = Product::query()
            ->select(
                'mp.id',
                'mp.ip_clsvenstyclr',
                'mp.ip_clsvensty',
                'mp.clsvenstyclr',
                'mp.clsvensty',
                'nc.norm_class_id',
                'nc.ip_class_id'
            )->from('master_products as mp')
            ->join('normalized_classes as nc', 'nc.ip_class_id', '=', 'mp.class_id')
            ->where('mp.company_id', '02')
            ->whereRaw('nc.norm_class_id != nc.ip_class_id')
            ->get();

        /** @var Product $product */
        foreach ($products as $product) {
            $clsvenstyclr = $this->padLeft($product->norm_class_id, 4, '0') . Str::substr($product->getIpClsvenstyclr(), 4);
            $clsvensty = $this->padLeft($product->norm_class_id, 4, '0') . Str::substr($product->getIpClsvensty(), 4);
            $product->setClsvenstyclr($clsvenstyclr)
                ->setClsvensty($clsvensty)
                ->save();
        }
    }

    private function fillVariantsNormalizedColumns()
    {
        $variants = Variant::query()
            ->select(
                'p.id',
                'p.ip_clsvenstyclr',
                'p.ip_clsvensty',
                'p.clsvenstyclr',
                'p.clsvensty',
                'nc.norm_class_id',
                'nc.ip_class_id'
            )->from('products as p')
            ->join('normalized_classes as nc', 'nc.ip_class_id', '=', 'p.class_id')
            ->where('p.company_id', '02')
            ->whereRaw('nc.norm_class_id != nc.ip_class_id')
            ->get();

        /** @var Variant $variant */
        foreach ($variants as $variant) {
            $clsvenstyclr = $this->padLeft($variant->norm_class_id, 4, '0') . Str::substr($variant->getIpClsvenstyclr(), 4);
            $clsvensty = $this->padLeft($variant->norm_class_id, 4, '0') . Str::substr($variant->getIpClsvensty(), 4);
            $variant->setClsvenstyclr($clsvenstyclr)
                ->setClsvensty($clsvensty)
                ->save();
        }
    }
}
