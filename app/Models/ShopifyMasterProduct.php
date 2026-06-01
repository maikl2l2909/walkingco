<?php

namespace App\Models;

use Illuminate\Support\Str;

class ShopifyMasterProduct
{
    private $product;
    private $store;

    /**
     * ShopifyMasterProduct constructor.
     *
     * @param ShopifyStore $store
     * @param Product      $product
     */
    public function __construct(ShopifyStore $store, Product $product)
    {
        $this->store   = $store;
        $this->product = $product;
    }

    /**
     * @return Product
     */
    public function getProduct()
    {
        return $this->product;
    }

    /**
     * @return mixed
     */
    public function getId()
    {
        return $this->product->id;
    }

    /**
     * @return mixed
     */
    public function getVariants()
    {
        return $this->product->mpVariants;
    }

    public function setShopifyProduct($data)
    {
        //todo
    }

    /**
     *
     * @return bool
     */
    public function imagesChanged(): bool
    {
        $productLastPushedAt = $this->product->storeProducts->last()->last_pushed_at;

        if ( ! empty($productLastPushedAt) && $this->product->images_updated_at > $productLastPushedAt) {
            return true;
        }

        return false;
    }

    /**
     * @return array
     */
    public function getImages(): array
    {
        $images = [];

        for ($i = 1; $i < 10; $i++) {
            if ( ! empty($this->product['image_'.$i])) {
                array_push($images, ['src' => $this->product['image_'.$i]]);
            }
        }

        return $images;
    }

    public function metafieldChanged()
    {

    }

    /**
     * @return array
     */
    public function getMetafield(): array
    {
        $dropshipSkus = Variant::getDropshipSkus([$this->product->clsvenstyclr]);
        $metafield    = [
            'color'         => $this->product->color,
            'class_id'      => $this->product->class_id,
            'vendor_id'     => $this->product->vendor_id,
            'style_id'      => $this->product->style_id,
            'color_id'      => $this->product->color_id,
            'footbed_id'    => $this->product->footbed_id,
            'clsvensty'     => $this->product->clsvensty,
            'clsvenstyclr'  => $this->product->clsvenstyclr,
            'company_id'    => $this->product->company_id,
            'dropship_skus' => count($dropshipSkus) > 0 ? $dropshipSkus[$this->product->clsvenstyclr] : '',
        ];

        if (!empty($this->product->getAddonsGroupId())) {
            $metafield['addons_group_id'] = $this->product->getAddonsGroupId();
            $metafield['addon_required'] = $this->product->isAddonRequired();
            $metafield['addon_discount'] = $this->product->getAddonDiscount();
        }

        return $metafield;
    }

    /**
     * @return ShopifyStore
     */
    public function getStore(): ShopifyStore
    {
        return $this->store;
    }

    /**
     * @return mixed|null
     */
    public function getShopifyProductId()
    {
        $storeProduct = $this->product->storeProducts->last();

        if ($storeProduct) {
            return $storeProduct->shopify_product_id;
        }

        return null;
    }

    public function getProductDifference($shopifyProduct) : array
    {
        $product = $this->product->toArray();
        $productDifference = [];
        $skippedKeys = ['id', 'handle'];

        foreach ($shopifyProduct as $key => $value) {
            $isProductFieldChanged = key_exists($key, $product) &&
                trim($value) !== trim($product[$key]) && ! in_array($key, $skippedKeys);
            if ($isProductFieldChanged) {
                if ($key === 'tags') {
                    $shopifyProductTags = array_map(function ($item) {
                        return trim($item);
                    }, explode(',', $value));
                    $productTags = array_map(function ($item) {
                        return trim($item);
                    }, explode(',', $product[$key]));
                    $tagsDifference = array_diff($shopifyProductTags, $productTags);
                    $reverseTagsDifference = array_diff($productTags, $shopifyProductTags);
                    if ( ! empty($tagsDifference) || ! empty($reverseTagsDifference)) {
                        $productDifference[$key] = $product[$key];
                    }
                } else {
                    if ($key === 'body_html') {
                        $cleanedValue = preg_replace("/\r*\n*\t*/", '', $value);
                        $cleanedProdValue = preg_replace("/\r*\n*\t*/", '', $product[$key]);
                        if ($cleanedValue !== $cleanedProdValue) {
                            $productDifference[$key] = $product[$key];
                        }
                    } else {
                        $productDifference[$key] = $product[$key];
                    }
                }
            }
        }

        if (empty($shopifyProduct->published_at) && $product['active']) {
            $productDifference['published'] = true;
        } else {
            if ( ! empty($shopifyProduct->published_at) && ! $product['active']) {
                $productDifference['published'] = false;
            }
        }

        if ($this->imagesChanged()) {
            $productDifference['images'] = $this->getImages();
        }

        $variants = $this->getVariantsForUpload($product, $shopifyProduct);
        if ( ! empty($variants)) {
            $productDifference['variants'] = $variants;
        }

        //handle options for Abeo store
        $productDifference['options'] = $this->getVariantOptions($product, $shopifyProduct);

        // skip updating options in case variants was not changed
        if (key_exists('options', $productDifference) && ! key_exists('variants', $productDifference)) {
            unset($productDifference['options']);
        } else if (key_exists('options', $productDifference) && empty($productDifference['options'])) {
            unset($productDifference['options']);
        }

        return $productDifference;
    }

    private function updateInventoryPolicy(array $variants, $product, $shopifyProduct)
    {
        $result = [];

        $virtualProductExportFlag = 20;
        $virtualProductWacCode = 6;
        /** @var Variant $variant */
        foreach ($product['mpVariants'] as $variant) {
            if ($variant->getCompanyId() == '02' &&
                $variant->getWacCode() === $virtualProductWacCode &&
                $variant->getExportFlag() === $virtualProductExportFlag) {

            }
        }


        return $result;
    }

    private function getVariantOptions($product, $shopifyProduct)
    {
        $options = [];
        $firstVariant = $product['mpVariants'][0];
        $isOptionOneExists = key_exists(1, $shopifyProduct->options);
        $isOptionTwoExists = key_exists(2, $shopifyProduct->options);
        $productHasColor = ! empty($product['color']);
        if ( ! empty($firstVariant->width)) {
            if ( ! $isOptionOneExists || ($isOptionOneExists && $shopifyProduct->options[1]->name !== 'Width') ||
                ( ! $isOptionTwoExists && $productHasColor)) {
                $options = [
                    ['name' => $shopifyProduct->options[0]->name, 'position' => 1],
                    ['name' => 'Width', 'position' => 2],
                ];

                if ( ! empty($product['color'])) {
                    $options[] = ['name' => 'Color', 'position' => 3];
                }
            }
        } else {
            if ( ! $isOptionOneExists || ($isOptionOneExists &&
                    $shopifyProduct->options[1]->name !== 'Color' && $productHasColor)) {
                $options = [
                    ['name' => $shopifyProduct->options[0]->name],
                    ['name' => 'Color'],
                ];
            }
        }

        return $options;
    }

    /**
     * @param array $product
     * @param       $shopifyProduct
     *
     * @return array
     */
    private function getVariantsForUpload(array $product, $shopifyProduct): array
    {
        $variants = [];
        $variantsForUpload = $this->newVariantsForStore($product['mpVariants'], $shopifyProduct);
        $shopifyVariants = $shopifyProduct->variants;
        $virtualProductExportFlag = 20;
        $virtualProductWacCode = 6;
        foreach ($product['mpVariants'] as $variant) {
            $shopifyVariant = array_filter($shopifyVariants, function ($item) use ($variant) {
                return $item->sku === $variant->sku;
            });

            $shopifyVariant = array_pop($shopifyVariant);
            if (! empty($shopifyVariant)) {
                if (true) {//todo remove
                    if ($variant->size && $variant->width && $product['color']) {
                        if ($shopifyVariant->option1 != $variant->size ||
                            $shopifyVariant->option2 != $variant->width ||
                            $shopifyVariant->option3 != $product['color']
                        ) {
                            $variants[] = [
                                'id'      => $shopifyVariant->id,
                                'option1' => $variant->size,
                                'option2' => $variant->width,
                                'option3' => $product['color'],
                            ];
                        }
                    } elseif ($variant->size && $variant->width && ! $product['color']) {
                        if ($shopifyVariant->option1 != $variant->size || $shopifyVariant->option2 != $variant->width) {
                            $variants[] = [
                                'id'      => $shopifyVariant->id,
                                'option1' => $variant->size,
                                'option2' => $variant->width,
                            ];
                        }
                    } elseif ($variant->size && ! $variant->width && $product['color']) {
                        if ($shopifyVariant->option1 != $variant->size || $shopifyVariant->option2 != $product['color']) {
                            $variants[] = [
                                'id'      => $shopifyVariant->id,
                                'option1' => $variant->size,
                                'option2' => $product['color'],
                            ];
                        }
                    }
                } else {
                    if ($shopifyVariant->option1 != $variant->size || $shopifyVariant->option2 != $variant->width) {
                        $variants[] = [
                            'id' => $shopifyVariant->id,
                            'option1' => $variant->size,
                            'option2' => empty($variant->width) ? null : $variant->width,
                        ];
                    }
                }

                // update inventory policy for company_id=02 , wac_code=6, export_flag=20
                /** @var Variant $variant */
                if ($variant->getCompanyId() == '02' &&
                    $variant->getWacCode() === $virtualProductWacCode &&
                    $variant->getExportFlag() === $virtualProductExportFlag &&
                    $shopifyVariant->inventory_policy !== 'continue') {
                    if (!empty($variants)) {
                        $length = count($variants);
                        $variants[$length-1]['inventory_policy'] = 'continue';
                    } else {
                        $variants[] = [
                            'id' => $shopifyVariant->id,
                            'inventory_policy' === 'continue',
                        ];
                    }
                }
            }
        }

        $existedSkus = array_map(function($variant) {
            return $variant->sku;
        }, $product['mpVariants']);
        $shopifyVariants = array_filter($shopifyProduct->variants, function($variant) use($existedSkus) {
            return in_array($variant->sku, $existedSkus);
        });

        if ( ! empty($variants)) {
            $productsIdsWithChangedOptions = array_map(function ($item) {
                return $item['id'];
            }, $variants);

            foreach ($shopifyVariants as $variant) {
                if (! in_array($variant->id, $productsIdsWithChangedOptions)) {
                    $variants[] = [
                        'id' => $variant->id,
                    ];
                }
            }
        }

        if (! empty($variantsForUpload)) {
            if (empty($variants)) {
                foreach ($shopifyVariants as $variant) {
                    $variants[] = [
                        'id' => $variant->id,
                    ];
                }
            }
            foreach ($variantsForUpload as $variant) {
                $variantData = [
                    'title'                => $product['title'],
                    'option1'              => $variant['size'],
                    'cost'                 => $variant['cost'],
                    'price'                => $variant['price'],
                    'compare_at_price'     => $variant['compare_at_price'],
                    'barcode'              => Str::removeFirstSymbols($variant['Barcode'], 0, 2),
                    'sku'                  => $variant['sku'],
                    'inventory_management' => 'shopify',
                    'tax_code'             => $variant['tax_code'],
                ];

                /** @var Variant $variant */
                if ($variant->getCompanyId() == '02' &&
                    $variant->getWacCode() === $virtualProductWacCode &&
                    $variant->getExportFlag() === $virtualProductExportFlag) {
                    $variantData['inventory_policy'] = 'continue';
                }

                if ($variant['width']) {
                    $variantData['option2'] = $variant['width'];
                }

                if (true && ! empty($product['color'])) {//todo remove
                    if ($variant['width']) {
                        $variantData['option3'] = $product['color'];
                    } else {
                        $variantData['option2'] = $product['color'];
                    }
                }

                array_push($variants, $variantData);
            }
        }

        return $variants;
    }

    public function newVariantsForStore($variants, $shopifyProduct) : array
    {
        $variantsForUpload = [];
        foreach ($variants as $variant) {
            $shopifyVariant = array_filter($shopifyProduct->variants, function ($item) use ($variant) {
                return $item->sku === $variant->sku;
            });
            if (empty($shopifyVariant)) {
                $duplicateVariants = array_filter($shopifyProduct->variants, function ($item) use ($variant) {
                    if ( ! empty($variant->width)) {
                        return $item->option1 === $variant->size && $item->option2 === $variant->width;
                    } else {
                        return $item->option1 === $variant->size;
                    }
                });
                if (empty($duplicateVariants)) {
                    $variantsForUpload[] = $variant;
                }
            }
        }

        return $variantsForUpload;
    }

    /**
     * @return array
     */
    public function getProductForUpload() : array
    {
        $handle = StoreProduct::getUniqueHandle($this->product->handle, $this->product->clsvenstyclr, $this->store->id);
        $data = [
            'product' => [
                'title'        => $this->product->title,
                'body_html'    => $this->product->body_html,
                'vendor'       => $this->product->vendor,
                'product_type' => $this->product->product_type,
                'handle'       => $handle,
                'tags'         => $this->product->tags,
                "metafields"   => [
                    [
                        "key"        => "ip_ids",
                        "value"      => json_encode($this->getMetafield()),
                        "value_type" => "json_string",
                        "namespace"  => "twc",
                    ],
                ],
            ],
        ];

        $data['product']['images'] = $this->getImages();
        $variants                  = [];
        foreach ($this->product['mpVariants'] as $key => $variant) {
            $isDuplicate = false;
            foreach ($variants as $v) {
                if ($v['option1'] === $variant['size']) {
                    $isDuplicate = true;
                    if (isset($v['option2'])) {
                        if ($v['option2'] === $variant['width']) {
                            $isDuplicate = true;
                        } else {
                            $isDuplicate = false;
                        }
                    }
                }
            }

            if (! $isDuplicate) {
                $variantData = [
                    'title'                => $this->product['title'],
                    'option1'              => $variant['size'],
                    'cost'                 => $variant['cost'],
                    'price'                => $variant['price'],
                    'compare_at_price'     => $variant['compare_at_price'],
                    'barcode'              => Str::removeFirstSymbols($variant['Barcode'], 0, 2),
                    'sku'                  => $variant['sku'],
                    'tax_code'             => $variant['tax_code'],
                    'inventory_management' => 'shopify',
                ];
                if ($variant['width']) {
                   $variantData['option2'] = $variant['width'];
                }
                if (true) {//todo remove
                    if ($this->product['color']) {
                        $variantData['option3'] = $this->product['color'];
                    }
                }
                array_push($variants, $variantData);
            }
        }
        $data['product']['variants'] = $variants;

        if ( ! empty($data['product']['variants'][0]['option2'])) {
            $data['product']['options'] = [
                ['name' => 'Size'],
                ['name' => 'Width'],
            ];
        } else {
            $data['product']['options'] = [
                ['name' => 'Size'],
            ];
        }

        if (true) {//todo remove
            if ($this->product['color']) {
                $data['product']['options'][] = ['name' => 'Color'];
            }
        }

        if (count($data['product']['options']) === 2 && $data['product']['options'][1]['name'] == 'Color') {
            if (!key_exists('option2', $data['product']['variants'][0]) && key_exists('option3', $data['product']['variants'][0])) {
                foreach ($data['product']['variants'] as &$variant) {
                    $variant['option2'] = $variant['option3'];
                    unset($variant['option3']);
                }
            }
        }

        return $data;
    }
}