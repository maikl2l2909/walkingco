<?php

namespace App\Console\Commands\Shiphero;

use App\Mail\ShipheroNotification;
use App\Models\Variant;
use App\Services\Logger\Shiphero as Logger;
use App\Services\Shiphero;
use function GuzzleHttp\Psr7\str;
use Illuminate\Console\Command;
use Illuminate\Config\Repository;
use Illuminate\Mail\Mailer;

class CreateProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:create-products {--limit=10000} {--created_after=2020-01-01}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create products in Shiphero';

    private $shiphero;
    private $config;
    private $log;

    /**
     * Create a new command instance.
     *
     * @param Shiphero $shiphero
     * @param Repository $config
     * @param Logger $log
     *
     * @return void
     */
    public function __construct(Shiphero $shiphero, Repository $config, Logger $log)
    {
        parent::__construct();
        $this->config   = $config;
        $this->shiphero = $shiphero;
        $this->log = $log;
    }

    /**
     * Execute the console command.
     *
     * @param Mailer $mail
     *
     */
    public function handle(Mailer $mail)
    {
        $createdAfter = $this->option('created_after');
        $limit = $this->option('limit');
        $primaryWhId = $this->config['app']['shiphero_primary_id'];
        $dropshipWhId = $this->config['app']['shiphero_dropship_id'];
        $errorMsg = [];
        $shipheroVendors = [];
        $this->shiphero->getVendorsChunked(function ($vendors) use (&$shipheroVendors) {
            try {
                foreach ($vendors as $key => $vendor) {
                    $shipheroVendors[$key] = trim(strtolower($vendor));
                }
            } catch (\Exception $exception) {
                $this->log->error('Getting vendors was failed', [
                    'Error message' => $exception->getMessage(),
                ]);
            }
        }, 100);

        try {
            $products = Variant::getDataForShiphero($createdAfter, $limit);

            foreach ($products as $product) {
                try {
                    if (!in_array(trim(strtolower($product->brand_name)), $shipheroVendors)) {
                        throw new \Exception("$product->brand_name is not in Shiphero vendors list.");
                    }
                    $product->vendor_id = array_search(trim(strtolower($product->brand_name)), $shipheroVendors);
                    $shipheroProduct    = $this->shiphero->createProduct($product, $primaryWhId, $dropshipWhId);
                    Variant::updateVariantFromShiphero($product->id, $shipheroProduct['id']);
                } catch (\Exception $e) {
                    $error = $e->getMessage();
                    $msg = 'SKU '.$product->sku.' - '.$error;
                    $this->log->error('Error creating product on Shiphero: ' . $msg);
                    if (stripos($error, 'already exists for the account') === false) {
                        $errorMsg[] = $msg;
                    }
                }
            }
            if (count($errorMsg)) {
                array_unshift($errorMsg, 'Error creating products on Shiphero.');
                $mail->send(new ShipheroNotification($errorMsg));
            }
        } catch (\Exception $e) {
            $message = 'Error creating products on Shiphero: ' . $e->getMessage();
            $this->log->error($message);
            $mail->send(new ShipheroNotification([$message]));
        }
    }
}
