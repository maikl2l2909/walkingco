<?php

namespace App\Services\Gglobal;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Illuminate\Support\Facades\Log;

class Auth
{
    private $http;

    private $filePath;

    private $credentials = [];

    private $apiUrl;

    private $apiKey;

    private $apiSecret;

    public function __construct(Client $http, string $credentialsFilePath, string $apiUrl, string $apiKey, string $apiSecret)
    {
        if (file_exists($credentialsFilePath)) {
            $content = file_get_contents($credentialsFilePath);
        } else {
            $content = '';
        }
        $this->http = $http;
        $this->filePath = $credentialsFilePath;
        $this->apiUrl = $apiUrl;
        $this->credentials = json_decode($content);
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
    }

    public function authorize()
    {
        $body = [
            'client_id' => $this->apiKey,
            'client_secret' => $this->apiSecret,
            'grant_type' => 'client_credentials',
        ];
        $url = $this->apiUrl.'/oauth/token';
        $response = $this->http->request(
            'POST',
            $url,
            [
                RequestOptions::HEADERS => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
                RequestOptions::FORM_PARAMS => $body,
                RequestOptions::HTTP_ERRORS => false,
            ]
        );
        $credentials = json_decode((string)$response->getBody());

        if (empty($credentials->access_token)) {
            throw new \Exception('Auth process failed');
        }

        $credentials->expires_timestamp = time() + $credentials->expires_in - (24 * 60 * 60);
        $this->credentials = $credentials;
        file_put_contents($this->filePath, json_encode($this->credentials));
    }

    public function getAccessToken() : string
    {
        try {
            if (empty($this->credentials->access_token) || $this->isAccessTokenExpired()) {
                $this->authorize();
            }
        } catch (\GuzzleHttp\Exception\GuzzleException $exception) {
            Log::error('Gglobal auth failed. ' . $exception->getMessage()); // todo replace general log
        } catch (\Exception $exception) {
            Log::error($exception->getMessage()); // todo replace general log
        }

        return $this->credentials->access_token ?? '';
    }

    public function isAccessTokenExpired() : bool
    {
        return ($this->credentials->expires_timestamp < time());
    }
}