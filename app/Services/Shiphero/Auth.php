<?php

namespace App\Services\Shiphero;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;

class Auth
{
    private $http;

    private $filePath;

    private $credentials = [];

    private $apiUrl;

    public function __construct(Client $http, string $credentialsFilePath, string $apiUrl)
    {
        if (file_exists($credentialsFilePath)) {
            $content = file_get_contents($credentialsFilePath);
        } else {
            $content = '';
        }
        $this->http        = $http;
        $this->filePath    = $credentialsFilePath;
        $this->apiUrl      = $apiUrl;
        $this->credentials = json_decode($content);
    }

    public function authorize(string $user, string $pass) {
        $body = json_encode([
            'username' => $user,
            'password' => $pass
        ]);
        $url = $this->apiUrl.'/auth/token';
        $response = $this->http->request(
            'POST',
            $url,
            [
                RequestOptions::HEADERS     => [
                    'Content-Type' => 'application/json',
                ],
                RequestOptions::BODY        => $body,
                RequestOptions::HTTP_ERRORS => false,
            ]
        );
        $credentials = json_decode((string)$response->getBody());
        if (empty($credentials->access_token)) {
            throw new \Exception('Auth process failed');
        }
        $credentials->expires_timestamp = time() + $credentials->expires_in;
        $this->credentials              = $credentials;
        file_put_contents($this->filePath, json_encode($this->credentials));
    }

    public function renewToken()
    {
        $body = json_encode([
            'refresh_token' => $this->credentials->refresh_token
        ]);
        $response = $this->http->request(
            'POST',
            $this->apiUrl.'/auth/refresh',
            [
                RequestOptions::HEADERS     => [
                    'Content-Type' => 'application/json',
                ],
                RequestOptions::BODY        => $body,
                RequestOptions::HTTP_ERRORS => false,
            ]
        );
        $credentials                          = json_decode((string)$response->getBody());
        $this->credentials->access_token      = $credentials->access_token;
        $this->credentials->expires_timestamp = $credentials->expires_in + time();
        file_put_contents($this->filePath, json_encode($this->credentials));

        return $this->credentials->access_token;
    }

    /**
     * @return mixed
     * @throws \Exception
     */
    public function getAccessToken()
    {
        if (empty($this->credentials->access_token)) {
            throw new \Exception('Auth procedure must be performed');
        }
        if ($this->isAccessTokenExpired()) {
            return $this->renewToken();
        }

        return $this->credentials->access_token;
    }

    public function isAccessTokenExpired()
    {
        return ($this->credentials->expires_timestamp < time());
    }
}