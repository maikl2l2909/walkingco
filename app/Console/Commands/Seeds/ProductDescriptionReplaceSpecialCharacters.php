<?php

namespace App\Console\Commands\Seeds;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProductDescriptionReplaceSpecialCharacters extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'descriptions:replace';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Replace all html special characters in description with a related characters.';

    private const HMTL_SPECIAL_CHARACTERS = [
        '&reg;'   => '®',
        '&nbsp;'  => ' ',
        '&sup2;'  => '²',
        '&sup3;'  => '³',
        '&trade;' => '™	',
        ''       => "'",
        '&amp;'   => '&',
        '&rsquo;' => '’',
        '&lsquo;' => '‘',
        ''       => '”	',
        ''       => '–',
        ''       => '–',
        ''       => '™',
        ''       => '…',
        ''       => '.',
        ''       => '‘',
    ];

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
     * @return mixed
     */
    public function handle()
    {
        $searches = array_keys(self::HMTL_SPECIAL_CHARACTERS);
        $replaces = array_values(self::HMTL_SPECIAL_CHARACTERS);

        Product::select('id', 'product_description', 'product_name')
            ->chunk(1000, function ($products) use ($searches, $replaces) {
                foreach ($products as $product) {
                    try {
                        $productName        = str_replace($searches, $replaces, $product->product_name);
                        $productDescription = str_replace($searches, $replaces, $product->product_description);
                        if ($productName !== $product->product_name ||
                            $productDescription !== $product->product_description) {
                                $product->update([
                                    'product_name'        => $productName,
                                    'product_description' => $productDescription,
                                ]);
                        }
                    } catch (\Exception $exception) {
                        Log::error('Update product description failed. '.$exception->getMessage());
                    }
                }
            });
    }
}
