<?php

namespace App\Providers;

use App\Services\Calendar\CalendarInterface;
use App\Services\Customers\CustomersInterface;
use App\Services\Gglobal\Client as GgClient;
use App\Services\Subscriptions\SubscriptionsInterface;
use App\Services\Customers\LocalApi;
use App\Services\Subscriptions\LocalApi as LocalSubscriptionApi;
use App\Services\GiftCards\GiftCardsInterface;
use App\Services\Orders\OrdersInterface;
use App\Services\Shiphero;
use App\Services\Stores\StoresInterface;
use Els\Shopify\Api;
use GuzzleHttp\Client;
use Illuminate\Config\Repository;
use Els\Shopify\Config;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use App\Services\Shopify\GraphQL\Api as GQApi;
use App\Services\Shopify\GraphQL\Client as GQClient;
use App\Services\Logger\Shiphero as Logger;
use App\Services\HttpClient\Client as HttpApiClient;
use App\Services\Gglobal\Auth as GglobalAuth;
use App\Services\Gglobal\Api as GglobalApi;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {

    }

    /**
     * Bootstrap any application services.
     *
     * @param Repository $config
     *
     * @return void
     */
    public function boot(Repository $config)
    {
        $this->app->singleton(Api::class, function () use ($config) {
            $params = [
                'domain'=>$config->get('app.domain'),
                'token' => $config->get('app.token')
            ];
            if($config->get('app.shopify_api_version')){
                $params['version'] = $config->get('app.shopify_api_version');
            }
            return new Api(new Client(), new Config($params));
        });
        $this->app->singleton(Shiphero\Auth::class, function () use ($config) {
            return new Shiphero\Auth(new Client(), storage_path('app/shiphero.json'), $config->get('app.shiphero_api_url'));
        });
        $app = $this->app;
        $this->app->singleton(Shiphero::class, function () use ($config, $app) {
            return new Shiphero(
                $app->make(Shiphero\Auth::class),
                new Shiphero\Client($config->get('app.shiphero_api_url').'/graphql'),
                $app->make(Logger::class)
            );
        });

        $this->app->singleton(Shiphero\Api::class, function () use ($config, $app) {
            return new Shiphero\Api(
                $app->make(Shiphero\Auth::class),
                new Shiphero\Client($config->get('app.shiphero_api_url').'/graphql'),
                $app->make(Logger::class)
            );
        });

        $this->app->bind(GQApi::class, function () use ($config) {
            return new GQApi(new GQClient(''),$config->get('app.shopify_graphql_api_version'));
        });

        $this->app->bind(CustomersInterface::class, function() use($config) {
            if ($config->get('app.customers_api_env') === 'local') {
                return new LocalApi();
            } else {
                return new \App\Services\Customers\Api(new HttpApiClient(new Client(['defaults' => [
                    'verify' => false
                ]]),[
                    'api_url' => $config->get('app.customers_api_url'),
                    'api_token' => $config->get('app.customers_api_token'),
                ]));
            }
        });

        $this->app->bind(SubscriptionsInterface::class, function() use($config) {
            if ($config->get('app.customers_api_env') === 'local') {
                return new LocalSubscriptionApi();
            } else {
                return new \App\Services\Subscriptions\Api(new HttpApiClient(new Client(['defaults' => [
                    'verify' => false
                ]]),[
                    'api_url' => $config->get('app.customers_api_url'),
                    'api_token' => $config->get('app.customers_api_token'),
                ]));
            }
        });

        $this->app->bind(StoresInterface::class, function() use($config) {
            return new \App\Services\Stores\Api(new HttpApiClient(new Client(['defaults' => [
                'verify' => false
            ]]),[
                'api_url' => $config->get('app.customers_api_url'),
                'api_token' => $config->get('app.customers_api_token'),
            ]));
        });

        $this->app->bind(OrdersInterface::class, function() use($config) {
            return new \App\Services\Orders\Api(new HttpApiClient(new Client(['defaults' => [
                'verify' => false
            ]]),[
                'api_url' => $config->get('app.customers_api_url'),
                'api_token' => $config->get('app.customers_api_token'),
            ]));
        });

        $this->app->bind(GiftCardsInterface::class, function() use($config) {
            return new \App\Services\GiftCards\Api(new HttpApiClient(new Client(['defaults' => [
                'verify' => false
            ]]),[
                'api_url' => $config->get('app.customers_api_url'),
                'api_token' => $config->get('app.customers_api_token'),
            ]));
        });

        $this->app->bind(CalendarInterface::class, function() use($config) {
            return new \App\Services\Calendar\Api(new HttpApiClient(new Client(['defaults' => [
                'verify' => false
            ]]),[
                'api_url' => $config->get('app.customers_api_url'),
                'api_token' => $config->get('app.customers_api_token'),
            ]));
        });

        Str::macro('slugShopifyHandle', function ($string) {
            $temp = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string), '-'));
            return preg_replace('/(-)+/', '-', $temp);
        });

        // remove first $number $char from $string
        Str::macro('removeFirstSymbols', function ($string, $char, $number) {
            if (strpos($string, str_repeat($char, $number)) === 0) {
                $result = substr($string, $number);
            } else {
                $result = $string;
            }

            return $result;
        });

        $this->app->singleton(GglobalAuth::class, function () use ($config) {
            return new GglobalAuth(
                new Client(),
                storage_path('app/gglobal.json'),
                $config->get('gglobal.api_url'),
                $config->get('gglobal.api_key'),
                $config->get('gglobal.api_secret')
            );
        });
        $this->app->singleton(GglobalApi::class, function () use ($config) {
            return new GglobalApi(
                new GgClient(new Client(), [ 'api_url' => $config->get('gglobal.api_url') ]),
                new GglobalAuth(
                    new Client(),
                    storage_path('app/gglobal.json'),
                    $config->get('gglobal.api_url'),
                    $config->get('gglobal.api_key'),
                    $config->get('gglobal.api_secret')
                )
            );
        });

    }
}
