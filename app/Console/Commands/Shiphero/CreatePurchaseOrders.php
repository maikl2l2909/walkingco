<?php

namespace App\Console\Commands\Shiphero;

use App\Models\Variant;
use App\Models\StoreVariant;
use App\Services\Csv;
use App\Mail\ShipheroNotification;
use App\Services\Shiphero;
use App\Services\Logger\Shiphero as Logger;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailer;

class CreatePurchaseOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:create-purchase-orders {--date=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create Purchase Orders on Shiphero.';

    private $shiphero;
    private $config;
    private $log;
    private $csv;
    private $errorMsg = [];
    /**
     * Create a new command instance.
     *
     * @param Shiphero   $shiphero
     * @param Repository $config
     * @param Logger $log
     * @param Csv $csv
     */
    public function __construct(Shiphero $shiphero, Repository $config, Csv $csv, Logger $log)
    {
        parent::__construct();
        $this->config   = $config;
        $this->shiphero = $shiphero;
        $this->log      = $log;
        $this->csv      = $csv;
    }

    /**
     * Execute the console command.
     *
     * @param Mailer $mail
     */
    public function handle(Mailer $mail)
    {
        $uploadPath = $this->config->get('app.inventory_upload_path') . DIRECTORY_SEPARATOR . 'po_uploads';
        $files = array_slice(scandir($uploadPath), 2);
        $date = ($this->option('date')) ? $this->option('date') : date('Ymd');
        $regexp = "/^PO" . $date . "[0-9]{6}\.txt$/";
        $poFiles = preg_grep($regexp, $files);

        if ($poFiles) {
            foreach ($poFiles as $poFile) {
                try{
                    $path = $uploadPath . DIRECTORY_SEPARATOR . $poFile;

                    $data = array_map('str_getcsv', file($path));
                    $pOrders = $this->prepareDataFromCsv($data);

                    foreach ($pOrders as $pOrder) {
                        try {
                            foreach ($pOrder['items'] as $item) {
                                $product = Variant::getBySku($item['sku']);
                                if (empty($product)) {
                                    throw new \Exception("The item {$item['sku']} not found.");
                                }
                                if (empty($product->shiphero_id)) {
                                    $storeVariant = StoreVariant::getByVariantId($product->id);
                                    if (empty($storeVariant)) {
                                        throw new \Exception("The item {$item['sku']} not found.");
                                    }
                                }
                            }
                            $this->shiphero->createPurchaseOrder($pOrder);
                        } catch (\Exception $e) {
                            $message = 'Error creating Purchase Order ' . $pOrder['po_number'] . ' : ' . $e->getMessage() ;
                            $this->log->error($message);
                            $this->errorMsg[] = $message;
                        }
                    }

                    rename($path, str_replace('.txt', '_processed.txt', $path));
                } catch (\Exception $e) {
                    $message = 'Error processing Purchase Order file '. $poFile . ' : ' . $e->getMessage();
                    $this->log->error($message);
                    $this->errorMsg[] = $message;
                    rename($path, str_replace('.txt', '_processed.txt', $path));
                }
            }
            if ($this->errorMsg) {
                $mail->send(new ShipheroNotification($this->errorMsg));
            }
        }
    }

    /**
     * @param $data
     *
     * @return array
     */
    private function prepareDataFromCsv($data)
    {
        $headers      = array_shift($data);
        $pOrders      = [];
        $dataLines    = [];
        $failedOrders = [];
        foreach ($data as $item) {
            $dataLines[] = array_combine($headers, $item);
        }

        try {
            $shipheroVendors     = [];
            $expectedWeightInLbs = '2lb';
            $poNumber            = 0;
            $totalPrice          = 0;

            $this->shiphero->getVendorsChunked(function ($vendors) use (&$shipheroVendors) {
                foreach ($vendors as $vendorId => $vendor) {
                    $shipheroVendors[$vendorId] = strtolower($vendor);
                }
            });

            foreach ($dataLines as $line) {
                try {
                    if (in_array($line['po_number'], $failedOrders)) {
                        continue;
                    }

                    $brandName = Variant::getVendorNameByProductSku($line['sku']);
                    $vendorId  = null;
                    if ( ! empty($brandName)) {
                        $vendorId = array_search(strtolower($brandName->brand_name), $shipheroVendors);
                    }

                    if (empty($vendorId))
                        throw new \Exception("Vendor is not found for " . $line['sku']);

                    if ($poNumber != $line['po_number']) {
                        $totalPrice = 0;
                        $pOrders[$line['po_number']] = [
                            'po_number' => $line['po_number'],
                            'vendor'    => trim($line['vendor']),
                            'po_date'   => $line['po_date'],
                            'shipping_price' => (float)$line['shipping_price'],
                            'warehouse_id'   => $this->config['app']['shiphero_primary_id'],
                            'vendor_id' => $vendorId
                        ];
                    }
                    $pOrders[$line['po_number']]['items'][] = [
                        'status'   => $line['status'],
                        'sku'      => $line['sku'],
                        'quantity' => $line['Quantity'],
                        'price'    => $line['price'],
                        'expected_weight_in_lbs' => $expectedWeightInLbs,
                        'vendor_id' => $vendorId
                    ];
                    $poNumber = $line['po_number'];
                    $totalPrice += $line['price'] * $line['Quantity'];
                    $pOrders[$line['po_number']]['subtotal_price'] = number_format($totalPrice, 2, '.', '');
                    $pOrders[$line['po_number']]['total_price'] = (string)number_format($pOrders[$line['po_number']]['subtotal_price'] + $pOrders[$line['po_number']]['shipping_price'], 2, '.', '');
                } catch (\Exception $e) {
                    if ( ! in_array($line['po_number'], $failedOrders)) {
                        $failedOrders[] = $line['po_number'];
                    }

                    if (key_exists($line['po_number'], $pOrders)) {
                        unset($pOrders[$line['po_number']]);
                    }

                    $this->errorMsg[] = $e->getMessage() . ' in PO #' . $line['po_number'];
                    $this->log->error($e->getMessage());
                }
            }
        } catch (\Exception $e) {
            $this->log->error($e->getMessage());
        }

        return $pOrders;
    }
}
