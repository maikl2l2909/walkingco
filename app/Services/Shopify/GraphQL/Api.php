<?php

namespace App\Services\Shopify\GraphQL;

use App\Models\ShopifyStoreCollection;
use App\Services\Shopify\Exception\NotCriticalApiException;
use GraphQL\Mutation;
use GraphQL\Query;
use GraphQL\Variable;

class Api {
    private $client;

    private $version;

    /**
     * Api constructor.
     *
     * @param Client $client
     * @param string $version
     */
    public function __construct(Client $client, $version = '2020-01')
    {
        $this->client = $client;
        $this->version = $version;
    }

    public function setCredentials(string $domain, string $token)
    {
        $this->client->setEndpointUrl('https://'.$domain.'/admin/api/'.$this->version.'/graphql.json');
        $this->client->setAuthorizationHeaders(['X-Shopify-Access-Token' => $token]);
    }

    /**
     * @param string $shopifyCollectionId
     *
     * @return array
     * @throws \Exception
     */
    public function collectionGet(string $shopifyCollectionId)
    {
        $query = (new Query('collection'))
            ->setVariables([
                new Variable('id', 'ID', true)
            ])->setArguments(['id' => '$id'])
            ->setSelectionSet([
                'id',
                'title',
                'handle',
                'description',
                'sortOrder'
            ]);

        $result = $this->client->runQuery(
            $query,
            true,
            ['id' => $shopifyCollectionId]
        )->getData();

        if (empty($result['collection']['id'])) {
            throw new \Exception('Collection not found.');
        }

        $result['collection']['sort_order'] = $result['collection']['sortOrder'];
        unset($result['collection']['sortOrder']);

        return $result['collection'];
    }

    /**
     * @param $collection
     *
     * @return mixed
     * @throws \Exception
     */
    public function collectionCreate(ShopifyStoreCollection $collection)
    {
        $mutation = (new Mutation('collectionCreate'))
            ->setVariables([new Variable('input', 'CollectionInput', true)])
            ->setArguments(['input' => '$input'])
            ->setSelectionSet([
                (new Query('collection'))->setSelectionSet(['id']),
                (new Query('userErrors'))->setSelectionSet(['field', 'message'])
            ]);

        $collection = ($this->client->runQuery(
            $mutation,
            true,
            ['input' => $collection->prepareCollectionStructure()])
        )->getData();

        if (empty($collection['collectionCreate']['collection']['id']))
            throw new \Exception('Collection was not created.');

        return $collection['collectionCreate']['collection']['id'];
    }


    /**
     * @param array $updatedCollectionFields
     *
     * @return array
     * @throws \Exception
     */
    public function collectionUpdate(array $updatedCollectionFields) : array
    {
        $mutation = (new Mutation('collectionUpdate'))
            ->setVariables([new Variable('input', 'CollectionInput', true)])
            ->setArguments(['input' => '$input'])
            ->setSelectionSet([
                (new Query('collection'))->setSelectionSet(['id']),
                (new Query('job'))->setSelectionSet(['id']),
                (new Query('userErrors'))->setSelectionSet(['field', 'message']),
            ]);

        $collection = ($this->client->runQuery(
            $mutation,
            true,
            ['input' => $updatedCollectionFields]
        ))->getData();

        if (empty($collection['collectionUpdate']['collection']['id']))
            throw new \Exception('Collection was not updated');

        return $collection['collectionCreate']['collection']['id'];
    }

    /**
     * @param string $shopifyCollectionId
     * @param array  $productIds
     *
     * @return boolean
     * @throws \Exception
     */
    public function collectionRemoveProducts(string $shopifyCollectionId, array $productIds) : bool
    {
        $mutation = (new Mutation('collectionRemoveProducts'))
            ->setVariables([
                new Variable('id', 'ID', true),
                new Variable('productIds', '[ID!]', true)
            ])->setArguments(['id' => '$id', 'productIds' => '$productIds'])
            ->setSelectionSet([
                (new Query('job'))->setSelectionSet(['id']),
                (new Query('userErrors'))->setSelectionSet(['field', 'message'])
            ]);

        $result = ($this->client->runQuery(
            $mutation,
            true,
            ['id' => $shopifyCollectionId, 'productIds' => $productIds]
        ))->getData();

        if (empty($result['collectionRemoveProducts']['job']['id'])){
            $this->handleCollectionError(
                'Products were not removed from collection ' . $shopifyCollectionId,
                $result['collectionRemoveProducts']['userErrors'] ?? []
            );
        }

        return true;
    }


    /**
     * @param string $shopifyCollectionId
     * @param array  $productIds
     *
     * @return boolean
     * @throws \Exception
     */
    public function collectionAddProducts(string $shopifyCollectionId, array $productIds) : bool
    {
        $mutation = (new Mutation('collectionAddProducts'))
            ->setVariables([
                new Variable('id', 'ID', true),
                new Variable('productIds', '[ID!]', true)
            ])->setArguments(['id' => '$id', 'productIds' => '$productIds'])
            ->setSelectionSet([
                (new Query('collection'))->setSelectionSet(['id']),
                (new Query('userErrors'))->setSelectionSet(['field', 'message'])
            ]);

        $products = ($this->client->runQuery(
            $mutation,
            true,
            ['id' => $shopifyCollectionId, 'productIds' => $productIds])
        )->getData();

        if (empty($products['collectionAddProducts']['collection']['id'])){
            $message = 'Products were not added to collection ' . $shopifyCollectionId;
            $this->handleCollectionError($message, $products['collectionAddProducts']['userErrors'] ?? []);
        }

        return true;
    }

    private function handleCollectionError($message, array $errors = [])
    {
        if($errors){
            $message .= $errors[0]['message'] ?? '';
            if(count($errors) === 1 && strpos($message, 'Error adding gid://shopify/Product') ){
                throw new NotCriticalApiException($message);
            }
        }
        throw new \Exception($message);
    }

    /**
     * @param string $shopifyCollectionId
     * @param array $orderedProducts
     *
     * @return array|object
     * @throws \Exception
     */
    public function collectionReorderProducts(string $shopifyCollectionId, array $orderedProducts) : array
    {
        $mutation = (new Mutation('collectionReorderProducts'))
            ->setVariables([
                new Variable('id', 'ID', true),
                new Variable('moves', '[MoveInput!]', true)
            ])->setArguments(['id' => '$id', 'moves' => '$moves'])
            ->setSelectionSet([
                (new Query('job'))->setSelectionSet(['id']),
                (new Query('userErrors'))->setSelectionSet(['field', 'message'])
            ]);

        $products = ($this->client->runQuery(
            $mutation,
            true,
            ['id' => $shopifyCollectionId, 'moves' => $orderedProducts]
        ))->getData();

        if (empty($products['collectionReorderProducts']['job']['id']))
            throw new \Exception('Products were not reordered in collection ' . $shopifyCollectionId);

        return $products;
    }

    /**
     * @return array|object
     * @throws \Exception
     */
    public function getPublicationsIds()
    {
        $query = (new Query('publications'))
            ->setArguments(["first" => 15])
            ->setSelectionSet([
                (new Query('edges'))
                    ->setSelectionSet([
                        (new Query('node'))
                            ->setSelectionSet([
                                'id',
                                'name',
                            ]),
                    ]),
                (new Query('pageInfo'))
                    ->setSelectionSet([
                        'hasNextPage',
                        'hasPreviousPage',
                    ]),
            ]);

        $result = $this->client->runQuery(
            $query,
            true
        )->getData();

        if (empty($result['publications']['edges'])) {
            throw new \Exception('Publications were not found.');
        }

        return $result['publications']['edges'];
    }


    /**
     * @param int   $productId
     * @param array $channels
     * @param bool  $publish
     *
     * @return array|object
     * @throws \Exception
     */
    public function salesChannelToggle(int $productId, array $channels, $publish = true)
    {
        $productId = 'gid://shopify/Product/' . $productId;

        $channelsIds = [];
        foreach ($channels as $channel) {
            $channelsIds[] = ['publicationId' => $channel];
        }

        $fieldName = $publish ? 'publishablePublish' : 'publishableUnpublish';
        $mutation = (new Mutation($fieldName))
            ->setVariables([
                new Variable('id', 'ID', true),
                new Variable('input', '[PublicationInput!]', true)
            ])->setArguments(['id' => '$id', 'input' => '$input'])
            ->setSelectionSet([
                (new Query('publishable'))->setSelectionSet(['availablePublicationCount', 'publicationCount']),
                (new Query('shop'))->setSelectionSet(['id']),
                (new Query('userErrors'))->setSelectionSet(['field', 'message'])
            ]);;

        $channel = ($this->client->runQuery(
            $mutation,
            true,
            ['id' => $productId, 'input' => $channelsIds]
        ))->getData();

        if (empty($channel['publishablePublish']['shop']['id']) &&
            empty($channel['publishableUnpublish']['shop']['id']))
            throw new \Exception('Sales channel was not updated in for product(mp) ' . $productId);

        return $channel;
    }

    /**
     * @param array $params
     *
     * @return array
     * @throws \Exception
     */
    public function searchProducts(array $params)
    {
        if (!key_exists('first', $params) && !key_exists('last', $params)) {
            $params['first'] = 25;
        }

        $variables       = [];
        $arguments       = [];
        $variablesValues = [];
        foreach ($params as $key => $value) {
            $type = 'String';
            if ($key === 'first' || $key === 'last') {
                $type = 'Int';
            }

            if ( ! empty($value)) {
                $variables[]           = new Variable($key, $type);
                $arguments[$key]       = '$'.$key;
                $variablesValues[$key] = $value;
            }
        }

        $query = (new Query('products'))
            ->setVariables($variables)->setArguments($arguments)
            ->setSelectionSet([
                (new Query('edges'))
                    ->setSelectionSet([
                        (new Query('node'))
                            ->setSelectionSet([
                                'id',
                                'title',
                                'handle',
                                'tags',
                                (new Query('featuredImage'))
                                    ->setSelectionSet(['originalSrc']),
                            ]),
                        'cursor',
                    ]),
                (new Query('pageInfo'))
                    ->setSelectionSet([
                        'hasNextPage',
                        'hasPreviousPage',
                    ]),
            ]);

        $result = $this->client->runQuery(
            $query,
            true,
            $variablesValues
        )->getData();

        if (empty($result['products']['edges']) || empty($result['products']['pageInfo'])) {
            throw new \Exception('Products were not found.');
        }

        $lastElem = count($result['products']['edges']) - 1;
        $nextPage = $result['products']['pageInfo']['hasNextPage'] ? $result['products']['edges'][$lastElem]['cursor'] : false;
        $prevPage = $result['products']['pageInfo']['hasPreviousPage'] ? $result['products']['edges'][0]['cursor'] : false;

         return [
            'result'    => $result['products']['edges'],
            'page_info' => [
                'previous' => $prevPage,
                'next'     => $nextPage,
            ],
        ];
    }

    /**
     * @param $productId
     *
     * @return mixed
     * @throws \Exception
     */
    public function setProductAsSubscription($productId)
    {
        $mutation = (new Mutation('productUpdate'))
            ->setVariables([
                new Variable('input', 'ProductInput', true)
            ])->setArguments(['input' => '$input'])
            ->setSelectionSet([
                (new Query('product'))->setSelectionSet(['id', 'requiresSellingPlan']),
                (new Query('userErrors'))->setSelectionSet(['field', 'message'])
            ]);

        $response = ($this->client->runQuery(
            $mutation,
            true,
            [
                'input' => [
                    'id' => 'gid://shopify/Product/'.$productId,
                    'requiresSellingPlan' => true,
                ],
            ]
        ))->getData();

        if (!empty($response['productUpdate']['userErrors'])) {
            throw new \Exception('Set product as subscription failed. Product ID: ' . $productId);
        }

        return $response['productUpdate']['product'];
    }
}