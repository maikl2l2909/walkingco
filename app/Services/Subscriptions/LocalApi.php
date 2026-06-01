<?php

namespace App\Services\Subscriptions;


class LocalApi implements SubscriptionsInterface
{
    private $subscriptionData = [
        "id" => 2,
        "shopify_variant_id" => 39276454576163,
        "domain" => "twcdev-walkingco.myshopify.com",
        "shopify_product_id" => 6546299355171,
        "title" => "Monthly subscription",
        "product_title" => "Product title",
        "description" => "Some description ... ",
        "price" => 30.00,
        "recurring_interval" => "month",
        "recurring_interval_count" => null,
        "recurrence_type" => "anniversary",
        "active" => true,
        "program_type" => "curated_products",
        "selection_method" => '',
        "collection_id" => null,
        "curated_products" => ["3010000511200016", "3010000512005066", "3010000512200060"],
        "image_1" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
        "image_2" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
        "image_3" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
        "image_4" => "",
        "image_5" => "",
        "image_6" => "",
        "image_7" => "",
        "image_8" => "",
        "image_9" => ""
    ];

    private $subscriptionsData = [
        [
            "id" => 2,
            "shopify_variant_id" => 39254053191715,
            "domain" => "twcdev-walkingco.myshopify.com",
            "shopify_product_id" => 4875870208035,
            "title" => "First subscription",
            "product_title" => "Product title",
            "description" => "Some description ... ",
            "price" => 30.00,
            "recurring_interval" => "month",
            "recurring_interval_count" => 1,
            "recurrence_type" => "anniversary",
            "active" => true,
            "program_type" => "curated_products",
            "selection_method" => '',
            "collection_id" => null,
            "curated_products" => ["3010000511200016", "3010000512005066", "3010000512200060"],
            "image_1" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_2" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_3" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_4" => "https://s3.us-west-2.amazonaws.com/dev-twctools/subscription-images/1615990517.jpg",
            "image_5" => "",
            "image_6" => "",
            "image_7" => "",
            "image_8" => "",
            "image_9" => ""
        ],
        [
            "id" => 3,
            "shopify_variant_id" => 6544676782115,
            "domain" => "twcdev-walkingco.myshopify.com",
            "shopify_product_id" => 4875870208035,
            "title" => "Second subscription",
            "product_title" => "Product title",
            "description" => "Some description ... ",
            "price" => 35.00,
            "recurring_interval" => "month",
            "recurring_interval_count" => 1,
            "recurrence_type" => "anniversary",
            "active" => true,
            "program_type" => "curated_products",
            "selection_method" => '',
            "collection_id" => null,
            "curated_products" => ["3010000511200016", "3010000512005066", "3010000512200060"],
            "image_1" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_2" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_3" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_4" => "https://s3.us-west-2.amazonaws.com/dev-twctools/subscription-images/1615990517.jpg",
            "image_5" => "",
            "image_6" => "",
            "image_7" => "",
            "image_8" => "",
            "image_9" => ""
        ],
        [
            "id" => 4,
            "variant_id" => 39254053191715,
            "domain" => "twcdev-walkingco.myshopify.com",
            "shopify_product_id" => 4875870208035,
            "title" => "Next subscription",
            "product_title" => "Product title",
            "description" => "Some description ... ",
            "price" => 40.00,
            "recurring_interval" => "month",
            "recurring_interval_count" => 1,
            "recurrence_type" => "anniversary",
            "active" => true,
            "program_type" => "curated_products",
            "selection_method" => '',
            "collection_id" => null,
            "curated_products" => ["3010000511200016", "3010000512005066", "3010000512200060"],
            "image_1" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_2" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_3" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
            "image_4" => "https://s3.us-west-2.amazonaws.com/dev-twctools/subscription-images/1615990517.jpg",
            "image_5" => "",
            "image_6" => "",
            "image_7" => "",
            "image_8" => "",
            "image_9" => ""
        ]
    ];

    private $contractCustomersData = [
        [
            "id" => 1312,
            "customer_first_name" => "John",
            "customer_last_name" => "Doe",
            "customer_email" => "john@doe.com",
            "phone" => '+375293382399'
        ],
        [
            "id" => 1313,
            "customer_first_name" => "Dmitry",
            "customer_last_name" => "Testovich",
            "customer_email" => "d.testovich@gmail.com",
            "phone" => '+375333383499'
        ]
    ];

    public function getSubscription($id)
    {
        return (object)$this->subscriptionData;
    }

    public function getContractCustomers(array $params = [])
    {
        return $this->contractCustomersData;
    }

    public function getContracts(array $params = [])
    {
        return [
            (object)[
                "id" => 123,
                "customer_first_name" => "John",
                "customer_last_name" => "Doe",
                "customer_email" => "john@doe.com",
                "phone" => '+375293382399',
                "zip" => 1212,
                "address_1" => "Nemiga 1",
                "city" => "Minsk",
                "state" => "IA",
                "country" => "US",
                "user_selection" => [
                    "size" => "40",
                    "width" => "M",
                    "gender" => "Unisex",
                    "footbed" => "Orthotic-Post"
                ],
                "subscription" => [
                    "id" => 2,
                    "shopify_variant_id" => 39254053191715,
                    "domain" => "twcdev-walkingco.myshopify.com",
                    "shopify_product_id" => 4875870208035,
                    "title" => "First subscription",
                    "product_title" => "Product title",
                    "description" => "Some description ... ",
                    "price" => 30.00,
                    "recurring_interval" => "month",
                    "recurring_interval_count" => 1,
                    "recurrence_type" => "anniversary",
                    "active" => true,
                    "program_type" => "curated_products",
                    "selection_method" => '',
                    "collection_id" => null,
                    "curated_products" => ["3010000511200016", "3010000512005066", "3010000512200060"],
                    "image_1" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                    "image_2" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                    "image_3" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                    "image_4" => "https://s3.us-west-2.amazonaws.com/dev-twctools/subscription-images/1615990517.jpg",
                    "image_5" => "",
                    "image_6" => "",
                    "image_7" => "",
                    "image_8" => "",
                    "image_9" => ""
                ],
                "billing_attempts" => [
                    (object)[
                        "id" => 1,
                        "order_number" => 2342334,
                        "sku" => "30100005112000161360",
                        "used_shopify_variant_id" => 3,
                        "billing_attempt_id" => 13131,
                        "status" => "success",
                        "created_at" => "2021-02-03",
                        "updated_at" => "2021-02-12"
                    ],
                    (object)[
                        "id" => 2,
                        "order_number" => 2342335,
                        "sku" => "30100005112000161360",
                        "used_shopify_variant_id" => 3,
                        "billing_attempt_id" => 13131,
                        "variant_id" => 10,
                        "status" => "success",
                        "created_at" => "2021-02-03",
                        "updated_at" => "2021-02-12"
                    ]
                ],
                "status" => "active",
                "subscription_name" => "New Test Subscription",
                "shopify_customer_id" => 2723593224227,
                "shopify_contract_id" => 23423422,
                "shop_name" => "WalkingCo",
                "domain" => "twcdev-walkingco.myshopify.com",
                "price" => 28.99,
                "created_at" => "2021-01-23",
                "updated_at" => "2021-01-23",
                "last_billed_at" => "2021-03-03",
                "next_bill_at" => "2021-03-03",
                "last_failed_at"   => "2021-03-03"
            ],
            (object)[
                "id" => 124,
                "customer_first_name" => "John",
                "customer_last_name" => "Doe",
                "customer_email" => "john@doe.com",
                "phone" => '+375293382399',
                "zip" => 1212,
                "address_1" => "Nemiga 1",
                "city" => "Minsk",
                "state" => "IA",
                "country" => "US",
                "user_selection" => [
                    "size" => "39",
                    "width" => "Regular",
                    "gender" => "Unisex",
                    "footbed" => "Metatarsal"
                ],
                "subscription" => [
                    "id" => 2,
                    "shopify_variant_id" => 39254053191715,
                    "domain" => "twcdev-walkingco.myshopify.com",
                    "shopify_product_id" => 4875870208035,
                    "title" => "First subscription",
                    "product_title" => "Product title",
                    "description" => "Some description ... ",
                    "price" => 30.00,
                    "recurring_interval" => "month",
                    "recurring_interval_count" => 1,
                    "recurrence_type" => "anniversary",
                    "active" => true,
                    "program_type" => "curated_products",
                    "selection_method" => '',
                    "collection_id" => null,
                    "curated_products" => ["3010000511200016", "3010000512005066", "3010000512200060"],
                    "image_1" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                    "image_2" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                    "image_3" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                    "image_4" => "https://s3.us-west-2.amazonaws.com/dev-twctools/subscription-images/1615990517.jpg",
                    "image_5" => "",
                    "image_6" => "",
                    "image_7" => "",
                    "image_8" => "",
                    "image_9" => ""
                ],
                "billing_attempts" => [
                    (object)[
                        "id" => 1,
                        "order_number" => 2342334,
                        "sku" => "30100005112000161360",
                        "variant_id" => 3,
                        "status" => "success",
                        "created_at" => "2021-02-03 11:59:00",
                        "updated_at" => "2021-02-12 11:59:00"
                    ],
                    (object)[
                        "id" => 2,
                        "order_number" => 2342335,
                        "sku" => "30100005112000161360",
                        "variant_id" => 10,
                        "status" => "success",
                        "created_at" => "2021-02-03 11:59:00",
                        "updated_at" => "2021-02-12 11:59:00"
                    ]
                ],
                "shopify_customer_id" => 2723593224227,
                "shopify_contract_id" => 23423423,
                "status" => "expired",
                "subscription_name" => "Second Test Subscription",
                "shop_name" => "WalkingCo",
                "domain" => "twcdev-walkingco.myshopify.com",
                "price" => 30.99,
                "created_at" => "2021-01-23",
                "updated_at" => "2021-01-23",
                "last_billed_at" => "2021-03-03",
                "next_bill_at" => "2021-03-03",
                "last_failed_at"   => "2021-03-03"
            ]
        ];
    }

    public function getSubscriptions(array $params = [])
    {
        return $this->subscriptionsData;
    }

    public function createSubscription(array $params)
    {
        return $this->subscriptionData;
    }

    public function updateSubscription($id, array $params)
    {
        return $this->subscriptionData;
    }

    public function onCancelContract($id)
    {
        return (object)[
            "id"         => 123,
            "status"     => "cancelled",
            "updated_at" => "2021-04-25"
        ];
    }

    public function onPauseContract($id)
    {
        return (object)[
            "id"         => 123,
            "status"     => "paused",
            "updated_at" => "2021-04-25"
        ];
    }

    public function onChargeContract($id)
    {
        return [];
    }

    public function onUpdateContract($id, array $data)
    {
        return (object)[
            "id" => 123,
            "customer_first_name" => "John",
            "customer_last_name" => "Doe",
            "customer_email" => "john@doe.com",
            "phone" => '+375293382399',
            "zip" => 1212,
            "address_1" => "Nemiga 2",
            "city" => "Minsk",
            "state" => "IA",
            "country" => "US",
            "user_selection" => [
                "size" => "40",
                "width" => "M",
                "gender" => "Unisex",
                "footbed" => "Orthotic-Post"
            ],
            "subscription" => [
                "id" => 2,
                "shopify_variant_id" => 39254053191715,
                "domain" => "twcdev-walkingco.myshopify.com",
                "shopify_product_id" => 4875870208035,
                "title" => "First subscription",
                "product_title" => "Product title",
                "description" => "Some description ... ",
                "price" => 30.00,
                "recurring_interval" => "month",
                "recurring_interval_count" => 1,
                "recurrence_type" => "anniversary",
                "active" => true,
                "program_type" => "curated_products",
                "selection_method" => '',
                "collection_id" => null,
                "curated_products" => ["3010000511200016", "3010000512005066", "3010000512200060"],
                "image_1" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                "image_2" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                "image_3" => "https://cdn.shopify.com/s/files/1/0043/6840/0430/products/Zoom_84e359ac-50f0-4a7b-8696-3a02e69beee2_1200x.jpg?v=1574233347%201200w",
                "image_4" => "https://s3.us-west-2.amazonaws.com/dev-twctools/subscription-images/1615990517.jpg",
                "image_5" => "",
                "image_6" => "",
                "image_7" => "",
                "image_8" => "",
                "image_9" => ""
            ],
            "billing_attempts" => [
                (object)[
                    "id" => 1,
                    "order_number" => 2342334,
                    "sku" => "30100005112000161360",
                    "used_shopify_variant_id" => 3,
                    "billing_attempt_id" => 13131,
                    "status" => "success",
                    "created_at" => "2021-02-03",
                    "updated_at" => "2021-02-12"
                ],
                (object)[
                    "id" => 2,
                    "order_number" => 2342335,
                    "sku" => "30100005112000161360",
                    "used_shopify_variant_id" => 3,
                    "billing_attempt_id" => 13131,
                    "variant_id" => 10,
                    "status" => "success",
                    "created_at" => "2021-02-03",
                    "updated_at" => "2021-02-12"
                ]
            ],
            "status" => "active",
            "subscription_name" => "New Test Subscription",
            "shopify_customer_id" => 2723593224227,
            "shopify_contract_id" => 23423422,
            "shop_name" => "WalkingCo",
            "domain" => "twcdev-walkingco.myshopify.com",
            "price" => 28.99,
            "created_at" => "2021-01-23",
            "updated_at" => "2021-01-23",
            "last_billed_at" => "2021-03-03",
            "next_bill_at" => "2021-03-03",
            "last_failed_at"   => "2021-03-03"
        ];
    }
}