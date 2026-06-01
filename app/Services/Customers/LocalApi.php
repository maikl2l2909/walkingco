<?php

namespace App\Services\Customers;


class LocalApi implements CustomersInterface
{
    private $customerData = [
        "id" => 1312312311,
        "first_name" => "Steve",
        "last_name" => "Lastnameson",
        "email" => "steve.lastnameson@example.com",
        "phone" => "+15142546011",
        "accepts_marketing" => true,
        "state" => 'enabled',
        "addresses" => [
            [
                "address1" => "123 Oak St",
                "address2" => "apt 1",
                "city" => "Ottawa",
                "province" => "ON",
                "phone" => "555-1212",
                "zip" => "123 ABC",
                "last_name" => "Lastnameson",
                "first_name" => "Mother",
                "country" => "CA",
                "default" => true
            ],
        ],
        "notes" => "A text field is an input field that merchants can type into. It has a range of options and supports several text formats including numbers. A text field is an input field that merchants can type into. It has a range of options and supports several text formats including numbers.",
        "company_details" => [
            'employee_id' => 211,
            'store_id' => 2,
        ],
        "total_spent" => "0.00",
        "orders_number" => 0,
        "orders" => [
            [
                "id" => 3681663,
                "name" => "#WK-1234",
                "details_url" => "https://walkingco.myshopify.com/admin/orders/3681663",
                "source" => "Online Store",
                "financial_status" => "paid",
                "fulfillement_status" => "fulfilled",
                "total_price" => "409.94",
                "total_tax" => "10.94",
                "currency" => "USD",
                "line_items" => [
                    [
                        "id" => 669751112,
                        "price" => "79.99",
                        "original_price" => "99.99",
                        "quantity" => 1,
                        "sku" => "57860127701090191060",
                        "product_title" => "IPod Nano",
                        "title" => "Black",
                        "properties" => [
                            [
                                "name" => "Target ID",
                                "value" => "12312312331",
                            ],
                        ],
                    ],
                ],
                "shipping_lines" => [
                    [
                        "name" => "Expedited Shipping",
                        "price" => "9.99",
                        "original_price" => "15.99",
                    ],
                ],
                "created_at" => "2020-01-01 00:00:00",
                "updated_at" => "2020-01-01 00:00:00",
            ],
            [
                "id" => 1314134,
                "name" => "#WK-1244",
                "details_url" => "https://walkingco.myshopify.com/admin/orders/3681663",
                "source" => "Online Store",
                "financial_status" => "paid",
                "fulfillement_status" => "fulfilled",
                "total_price" => "439.94",
                "total_tax" => "13.94",
                "currency" => "USD",
                "line_items" => [
                    [
                        "id" => 12314,
                        "price" => "79.99",
                        "original_price" => "99.99",
                        "quantity" => 1,
                        "sku" => "57860137715100181080",
                        "product_title" => "IPod Nano",
                        "title" => "Black",
                        "properties" => [
                            [
                                "name" => "Target ID",
                                "value" => "124",
                            ],
                            [
                                "name" => 'Discounted Price',
                                "value" => "12",
                            ],
                        ],
                    ],
                    [
                        "id" => 12343,
                        "price" => "79.99",
                        "original_price" => "99.99",
                        "quantity" => 1,
                        "sku" => "57860137715100181080",
                        "product_title" => "IPod Nano",
                        "title" => "Black",
                        "properties" => [
                            [
                                "name" => "Target ID",
                                "value" => "12331",
                            ],
                            [
                                "name" => 'Discounted Price',
                                "value" => "32",
                            ],
                        ],
                    ],
                ],
                "shipping_lines" => [
                    [
                        "name" => "Expedited Shipping",
                        "price" => "9.99",
                        "original_price" => "15.99",
                    ],
                ],
                "created_at" => "2020-01-01 00:00:00",
                "updated_at" => "2020-01-01 00:00:00",
            ],

        ],
        "rewards" => [
            [
                "id" => 13123123,
                "details_url" => "https://walkingco.myshopify.com/admin/discounts/3681663",
                "code" => "223003TEST",
                "amount" => "20.00",
                "status" => "active",
                "created_at" => "2020-01-01 00:00:00",
                "updated_at" => "2020-01-01 00:00:00",
            ],
        ],
        "reward_points" => [
            "points_available" => 25,
            "points_pending" => 0,
        ],
        "created_at" => "2020-01-01 00:00:00",
        "updated_at" => "2020-01-01 00:00:00",
    ];

    public function getCustomer($id)
    {
        return $this->customerData;
    }

    public function getCustomers(array $params = [])
    {
        return [
            [
                'id' => 122332,
                'first_name' => 'Steve',
                'last_name' => 'Smith',
                'email' => 'smith@example.com',
                'phone' => '+234413413423',
                'accepts_marketing' => false,
                'addresses' => [],
                'notes' => '',
                'company_details' => null,
                'total_spent' => '0.00',
                'orders_number' => 0,
                'created_at' => '2020-01-01 00:00:00',
                'updated_at' => '2020-02-02 00:00:00',
            ],
            [
                'id' => 123122,
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'j.doe@example.com',
                'phone' => '+234423413423',
                'accepts_marketing' => false,
                'addresses' => [],
                'notes' => '',
                'company_details' => null,
                'total_spent' => '1234.00',
                'orders_number' => 7,
                'created_at' => '2020-02-01 00:00:00',
                'updated_at' => '2020-02-02 00:00:00',
            ],
            [
                'id' => 345323,
                'first_name' => 'Legolas',
                'last_name' => 'Elf',
                'email' => 'elf@example.com',
                'phone' => '+2334134213421',
                'accepts_marketing' => false,
                'addresses' => [],
                'notes' => '',
                'company_details' => null,
                'total_spent' => '12213.00',
                'orders_number' => 34,
                'created_at' => '2020-01-01 00:00:00',
                'updated_at' => '2020-02-02 00:00:00',
            ],
            [
                'id' => 4232321,
                'first_name' => 'Boromir',
                'last_name' => 'Human',
                'email' => 'boromir@example.com',
                'phone' => '+233413131412',
                'accepts_marketing' => false,
                'addresses' => [],
                'notes' => '',
                'company_details' => null,
                'total_spent' => '4343.00',
                'orders_number' => 9,
                'created_at' => '2020-01-01 00:00:00',
                'updated_at' => '2020-02-02 00:00:00',
            ],
            [
                'id' => 6525345,
                'first_name' => 'Aragorn',
                'last_name' => 'King',
                'email' => 'king@example.com',
                'phone' => '+24324213421',
                'accepts_marketing' => false,
                'addresses' => [],
                'notes' => '',
                'company_details' => null,
                'total_spent' => '345.00',
                'orders_number' => 3,
                'created_at' => '2020-01-01 00:00:00',
                'updated_at' => '2020-02-02 00:00:00',
            ]
        ];
    }

    public function createCustomer(array $params)
    {
        return $this->customerData;
    }

    public function updateCustomer($id, array $params)
    {
        return $this->customerData;
    }

    public function getOfflineStores()
    {
        return [
            ['id' => 1223, 'name' => "test"],
            ['id' => 112, 'name' => "Apple"],
            ['id' => 11, 'name' => "Juice"],
        ];
    }

    public function adjustRewardPoints($id, array $data)
    {
        return $data;
    }

}