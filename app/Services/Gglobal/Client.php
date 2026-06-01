<?php

namespace App\Services\Gglobal;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;

class Client
{
    const HTTP_GET = 'GET';
    const HTTP_POST = 'POST';
    const HTTP_PUT = 'PUT';
    const HTTP_DELETE = 'DELETE';

    private $config = [
        'api_url' => '',
        'api_token' => ''
    ];

    private $http;

    public function __construct(ClientInterface $http, array $config)
    {
        $this->http = $http;
        $this->config = $config;
    }

    public function setCredentials(string $token)
    {
        $this->config['api_token'] = $token;
    }

    public function get($resource, array $params = [])
    {
        return $this->request(self::HTTP_GET, $resource, $params);
    }

    public function post($resource, array $params)
    {
        return $this->request(self::HTTP_POST, $resource, $params);
    }

    public function put($resource, array $params)
    {
        return $this->request(self::HTTP_PUT, $resource, $params);
    }

    public function delete($resource, array $params = [])
    {
        return $this->request(self::HTTP_DELETE, $resource, $params);
    }

    private function request($method, $resource, $params = [])
    {
        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->config['api_token']
        ];
        $path = $resource;
        $body = '';
        if (!empty($params)) {
            $body = json_encode($params);
            $headers['Content-Length'] = strlen($body);
        }
        $url = $this->config['api_url'] . '/client/' . $path;
        $response = $this->send($method, $url, $headers, $body);
        return $this->processResponse($response);
    }

    private function processResponse(ResponseInterface $response)
    {
        $code = $response->getStatusCode();
        $body = (string)$response->getBody();
        if (!$body) {
            throw new \Exception('Empty response. HTTP '.$code);
        }

        $data = json_decode($body);
        if (isset($data)) {
            if($code < 300){
                return $data;
            }else if(!empty($data->error)){
                throw new \Exception($data->error);
            }else{
                throw new \Exception('Unrecognized error. HTTP '. $code . !empty($body) ? $body : '');
            }
        } else {
            throw new \Exception('Invalid response format. HTTP '.$code);
        }
    }

    private function send($method, $url, $headers, $body)
    {
        return $this->http->request(
            $method,
            $url,
            [
                RequestOptions::HEADERS => $headers,
                RequestOptions::BODY => $body,
                RequestOptions::HTTP_ERRORS => false
            ]
        );
    }
}