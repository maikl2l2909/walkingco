<?php
namespace App\Services;

use App\Services\Shiphero\Auth;
use App\Services\Shiphero\Client;
use App\Services\Logger\Shiphero as Logger;
use Illuminate\Support\Str;

class Shiphero
{
    const CREDIT_LIMIT_EXCESS_CODE = 30;

    private $client;

    private $auth;

    public function __construct(Auth $auth, Client $client, Logger $log)
    {
        $this->auth = $auth;
        $this->client = $client;
        $this->log = $log;
    }

    /**
     * @param array $pOrder
     *
     * @return mixed|string
     */
    public function createPurchaseOrder(array $pOrder)
    {
        $query = "
            mutation{
              purchase_order_create(
                data:
                {
                  po_number:\"{$pOrder['po_number']}\",
                  subtotal:\"{$pOrder['subtotal_price']}\",
                  shipping_price:\"{$pOrder['shipping_price']}\",
                  total_price:\"{$pOrder['total_price']}\",
                  warehouse_id:\"{$pOrder['warehouse_id']}\",
                  line_items:["
        ;

        foreach ($pOrder['items'] as $item) {
            $query .= "
              {
                sku:\"{$item['sku']}\",
                quantity:{$item['quantity']},
                expected_weight_in_lbs:\"{$item['expected_weight_in_lbs']}\",
                price:\"{$item['price']}\",
                vendor_id:\"{$item['vendor_id']}\"
              },";
        }

        $query .= "],
              po_date:\"{$pOrder['po_date']}\",
              vendor_id:\"{$pOrder['vendor_id']}\",
            }
          ){
            request_id
            complexity
            purchase_order{
              id
            }
          }
        }";

        $response = $this->requestRaw($query);

        if (isset($response['data'])
            && isset($response['data']['purchase_order_create'])
            && isset($response['data']['purchase_order_create']['purchase_order'])
        ) {
            return $response['data']['purchase_order_create']['purchase_order'];
        }

        return '';
    }

    public function createInventorySyncBatch(string $warehouseId, string $fileUrl): string
    {
        $query = <<<QUERY
mutation{
  inventory_sync(data:{
    url:"$fileUrl",
    warehouse_id:"$warehouseId"
  }){
    request_id
    complexity
    sync_id
  }
}
QUERY;
        $response = $this->requestRaw($query);

        if (isset($response['data'])
            && isset($response['data']['inventory_sync'])
            && isset($response['data']['inventory_sync']['sync_id'])
        ) {
            return $response['data']['inventory_sync']['sync_id'];
        }

        return '';
    }

    /**
     * @param string $syncId
     *
     * @return mixed|string
     */
    public function abortInventorySyncBatch(string $syncId)
    {
        $query = <<<QUERY
mutation{
  inventory_sync_abort(data:{
    sync_id:"$syncId",
    reason:"Too long in pending state"
  }){
    request_id
    complexity
    sync{
      id
    }
  }
}
QUERY;
        $response = $this->requestRaw($query);

        if (isset($response['data'])
            && isset($response['data']['inventory_sync_abort'])
            && isset($response['data']['inventory_sync_abort']['sync'])
            && isset($response['data']['inventory_sync_abort']['sync']['id'])
        ) {
            return $response['data']['inventory_sync_abort']['sync']['id'];
        }

        return '';
    }

    public function getInventorySyncStatus(string $syncId)
    {
        $query = <<<QUERY
query{
  inventory_sync_status(id:"$syncId"){
    request_id
    complexity
    data{
        id
        warehouse_id
        total_count
        status
        error
    }
  }
}
QUERY;
        $response = $this->requestRaw($query);

        if (isset($response['data'])
            && isset($response['data']['inventory_sync_status'])
        ) {
            return $response['data']['inventory_sync_status']['data'];
        }

        return [];
    }

    public function getInventorySyncStatuses($warehouseId)
    {
        $query = <<< EOT
query {
  inventory_sync_statuses (warehouse_id:"$warehouseId") {
    request_id
    complexity
    data(last: 10) {
      edges {
        node {
          id
          url
          warehouse_id
          total_count
          status
          error
          created_at
          updated_at
        }
      }
    }
  }
}
EOT;

        $response = $this->requestRaw($query);
        if (isset($response['data'])
            && isset($response['data']['inventory_sync_statuses'])
            && isset($response['data']['inventory_sync_statuses']['data'])) {
            return $response['data']['inventory_sync_statuses']['data']['edges'];
        }

        return [];
    }

    /**
     * Request for a Shiphero Vendors List
     *
     * @param string $limit
     * @param string $endCursor
     *
     * @return array|mixed
     */
    public function getVendors(string $limit, string $endCursor)
    {
        $query = <<<QUERY
query {
  vendors {
    complexity
   data (after: "$endCursor", first: $limit) {
    pageInfo{
        endCursor
        hasNextPage
  	  }
    edges {
      node {
        id
        name
      }
    }
  }
  }
}
QUERY;

        $response = $this->requestRaw($query);
        if (
            isset($response['data']) &&
            isset($response['data']['vendors']) &&
            isset($response['data']['vendors']['data'])
        ) {
            $vendorsList = $response['data']['vendors']['data']['edges'];
            $vendorNamesList = [];
            foreach ($vendorsList as $vendor) {
                $vendorNamesList[$vendor['node']['id']] = $vendor['node']['name'];
            }
            array_push($vendorNamesList, $response['data']['vendors']['data']['pageInfo']);

            return $vendorNamesList;
        }

        return [];
    }

    /**
     * Request for a Shiphero products
     *
     * @param string $limit
     * @param string $endCursor
     *
     * @return array|mixed
     */
    public function getProducts(string $limit, string $endCursor)
    {
        $query = <<<QUERY
query{
  products{
    request_id
    complexity
    data(after: "$endCursor", first: $limit){
      pageInfo{
        endCursor
        hasNextPage
  	  }
      edges{
    	node{
          id,
          sku
        }
  	  }
    }
  }
}
QUERY;

        $response = $this->requestRaw($query);
        if (
            isset($response['data']) &&
            isset($response['data']['products']) &&
            isset($response['data']['products']['data'])
        ) {
            $products = $response['data']['products']['data']['edges'];
            $productsList = [];
            foreach ($products as $product) {
                $productsList[] = [
                    'id' => $product['node']['id'],
                    'sku' => $product['node']['sku']
                ];
            }
            array_push($productsList ,$response['data']['products']['data']['pageInfo']);

            return $productsList;
        }

        return [];
    }

    /**
     * Request for the creation of Shiphero product
     *
     * @param object $product
     * @param string $primaryWhId
     * @param string $dropshipWhId
     *
     * @return array|mixed
     */
    public function createProduct($product, $primaryWhId, $dropshipWhId)
    {
        $barcode = strlen($product->gtin) >= 14 ? Str::removeFirstSymbols($product->gtin, 0, 2) : $product->gtin;
        $query = <<<QUERY
mutation {
  product_create(data: {
    name: "{$product->ip_description}"
    sku: "{$product->sku}"
    barcode: "{$barcode}",
    price: "{$product->current_price}",
    vendors: {
      vendor_id: "{$product->vendor_id}"
      vendor_sku: "{$product->sku}"
    }
    warehouse_products: [
      {
        warehouse_id: "$primaryWhId"
        on_hand: {$product->primary_qty},
        price: "{$product->current_price}"
      },
      {
        warehouse_id: "$dropshipWhId"
        on_hand: {$product->dropship_qty},
        price: "{$product->current_price}"
   		}
    ]
  }
  ) {
    request_id
    complexity
    product {
      id
    }
  }
}
QUERY;

        $response = $this->requestRaw($query);
        if (
            isset($response['data']) &&
            isset($response['data']['product_create']) &&
            isset($response['data']['product_create']['product'])
        ) {
            return $response['data']['product_create']['product'];
        }

        return [];
    }

    private function requestRaw(string $query, array $variables = [])
    {
        $errorDetails = [];
        $errorDetails['code'] = '';
        do {
            try {
                $this->client->setAccessToken($this->auth->getAccessToken());
                $response = $this->client->runRawQuery($query, true);

                return $response->getResults();
            } catch (\GraphQL\Exception\QueryError $e) {
                if (property_exists($e, 'errorDetails')) {
                    $errorDetails = $e->getErrorDetails();
                }
                if ($errorDetails['code'] == 30) {
                    $errorCode = $errorDetails['code'];
                    $errorDetails['code'] = '';
                    $timeRemaining = (int) $errorDetails['time_remaining'];
                    sleep($timeRemaining);
                } else {
                    throw $e;
                }
            }
        } while (isset($errorCode) &&  $errorCode === self::CREDIT_LIMIT_EXCESS_CODE);
    }

    public function getProductsChunked(callable $callback, $limit = 100)
    {
        $this->getChunkedItems('getProducts', $callback, $limit);
    }

    public function getVendorsChunked(callable  $callback, $limit = 100)
    {
        $this->getChunkedItems('getVendors', $callback, $limit);
    }

    private function getChunkedItems($methodName, $callback, $limit = 100)
    {
        $endCursor = '';
        $hasNextPage = '';
        do {
            try {
                $items = $this->{$methodName}($limit, $endCursor);
                $points = array_pop($items);
                $endCursor = $points['endCursor'];
                $hasNextPage = $points['hasNextPage'];
                $callback($items);
            }catch(\Exception $e){
                $this->log->error($e->getMessage());
            }
        } while ($hasNextPage);
    }
}
