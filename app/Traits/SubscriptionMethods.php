<?php
/**
 * Created by PhpStorm.
 * User: user
 * Date: 13.11.19
 * Time: 16.52
 */

namespace App\Traits;


trait SubscriptionMethods
{
    public static function getSelectionSortOrder($selectionMethod)
    {
        switch ($selectionMethod) {
            case 'lowest_price':
                return 'price_asc';
            case 'highest_price':
                return 'price_desc';
            case 'highest_quantity':
                return 'quantity_desc';
            case 'random':
                return 'random';
            default:
                return '';
        }
    }

    public static function prepareFootbedOptionsFromNumber(array $options): array
    {
        $preparedOptions = [];
        foreach ($options as $option) {
            switch ($option) {
                case 1:
                case 4:
                    $preparedOptions[] = 'Orthotic-Neutral';
                    break;
                case 2:
                case 5:
                    $preparedOptions[] = 'Orthotic-Metatarsal';
                    break;
                case 3:
                case 6:
                    $preparedOptions[] = 'Orthotic-Post';
                    break;
            }
        }

        return array_unique($preparedOptions);
    }

    public static function prepareFootbedOptionsFromString(string $option): array
    {
        $preparedOptions = [];
        switch ($option) {
            case 'Orthotic-Neutral':
                $preparedOptions = array_merge($preparedOptions, [1, 4]);
                break;
            case 'Orthotic-Metatarsal':
                $preparedOptions = array_merge($preparedOptions, [2, 5]);
                break;
            case 'Orthotic-Post':
                $preparedOptions = array_merge($preparedOptions, [3, 6]);
                break;
        }

        return $preparedOptions;
    }
}