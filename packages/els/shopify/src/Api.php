<?php
namespace Els\Shopify;

use Els\Shopify\Exception\ApiException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\RequestOptions;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\ResponseInterface;

class Api implements RestInterface
{
    const HTTP_GET = 'GET';
    const HTTP_POST = 'POST';
    const HTTP_PUT = 'PUT';
    const HTTP_DELETE = 'DELETE';

    const THROTTLING_LIMIT_HTTP_CODE = 429;

    private $config;

    private $http;

    public function __construct(ClientInterface $http, ConfigInterface $config)
    {
        $this->http = $http;
        $this->config = $config;
    }

    public function setCredentials($domain, $token)
    {
        $this->config->set('domain',$domain);
        $this->config->set('token',$token);
    }

    public function get($resource, array $params = [])
    {
        return $this->request(self::HTTP_GET,$resource,$params);
    }

    public function post($resource, array $params)
    {
        return $this->request(self::HTTP_POST,$resource,$params);
    }

    public function put($resource, array $params)
    {
        return $this->request(self::HTTP_PUT,$resource,$params);
    }

    public function delete($resource, array $params = [])
    {
        return $this->request(self::HTTP_DELETE,$resource,$params);
    }

    public function eachPage(string $resource, callable $callback, array $params = [])
    {
        $result = [''];
        if(isset($params['since_id'])){
            $items = [];
            $params = array_merge(['limit' => 250], $params);
            do{
                try{
                    $items = $this->get($resource, array_merge(['limit' => 250], $params));
                    $callback($items);
                    if(!empty($items)){
                        $lastItem = end($items);
                        if(!empty($lastItem->id)){
                            $params['since_id'] = $lastItem->id;
                        }
                    }
                }catch (\Exception $e){
                    Log::error($e->getMessage());//todo as a callback
                }
            }while($items);
        }elseif($this->config->has('version')){
            $token = '';
            do{
                try {
                    $params = array_merge(['limit' => 250], $params);
                    if($token){
                        $params['page_info'] = $token;
                        $params = $this->leaveAllowedParams(['page_info','limit','fields','presentment_currencies'], $params);
                    }
                    $response = $this->request(self::HTTP_GET, $resource, $params, true);
                    $result = $this->processResponse($response);
                    $token = $this->getNextPageToken($response);
                    $callback($result);
                } catch (\Exception $e) {
                    Log::error($e->getMessage());//todo as a callback
                }
            }while(!empty($result) && !empty($token));
        }else{
            for ($i = 1; !empty($result); $i++) {
                try {
                    $result = $this->get($resource, array_merge(['limit' => 250, 'page' => $i], $params));
                    $callback($result);
                } catch (\Exception $e) {
                    Log::error($e->getMessage());//todo as a callback
                }
            }
        }
    }

    private function leaveAllowedParams(array $allowed, array $params = [])
    {
        foreach ($params as $k => $v){
            if(!in_array($k, $allowed)){
                unset($params[$k]);
            }
        }
        return $params;
    }

    public function getPaginated(string $resource, array $params = [])
    {
        if(!empty($params['page'])){
            unset($params['page']);
        }
        $response = $this->request(self::HTTP_GET,$resource,$params, true);
        $result = $this->processResponse($response);
        return [
            'result' => $result,
            'page_info' => [
                'next' => $this->getNextPageToken($response),
                'previous' => $this->getPrevPageToken($response)
            ]
        ];
    }

    private function request($method, $resource, $params = [], $unprocessedResponse = false)
    {
        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Accept' => 'application/json',
            'X-Shopify-Access-Token' => $this->config->get('token')
        ];
        $path = $resource . '.json';
        $version = $this->config->has('version') ? $this->config->get('version') : '';
        $body = '';
        if (!empty($params)) {
            if ($method === self::HTTP_POST || $method === self::HTTP_PUT) {
                $body = json_encode($params);
                $headers['Content-Length'] = strlen($body);
            } else {
                $path .= '?'.http_build_query($params);
            }
        }
        if($version){
            $url = 'https://'. $this->config->get('domain') .'/admin/api/'.$version .'/'. $path;
        }else{
            $url = 'https://'. $this->config->get('domain') .'/admin/' . $path;
        }
        $response = $this->send($method,$url,$headers,$body);
        if($unprocessedResponse){
            return $response;
        }else{
            return $this->processResponse($response);
        }
    }

    private function getNextPageToken($response)
    {
        $linkHeaders = $response->getHeader('Link');
        if(!empty($linkHeaders[0])){
            $tokens = $this->parsePaginationLinkHeader($linkHeaders[0]);
            return $tokens['next'] ?? null;
        }
        return null;
    }

    private function getPrevPageToken($response)
    {
        $linkHeaders = $response->getHeader('Link');
        if(!empty($linkHeaders[0])){
            $tokens = $this->parsePaginationLinkHeader($linkHeaders[0]);
            return $tokens['previous'] ?? null;
        }
        return null;
    }

    private function parsePaginationLinkHeader ($headerLink)
    {

        $available_links = [];
        $links = explode(',', $headerLink);
        foreach ($links as $link){

            if (preg_match('/<(.*)>;\srel=\\"(.*)\\"/', $link, $matches)) {

                $query_str = parse_url($matches[1], PHP_URL_QUERY);
                parse_str($query_str, $query_params);
                $available_links[$matches[2]] = $query_params['page_info'];
            }
        }

        return $available_links;
    }

    private function processResponse(ResponseInterface $response)
    {
        $body = (string)$response->getBody();
        if(!$body)
            throw new ApiException('Empty response');

        $data = json_decode($body);
        if(!empty($data)){
            $val = reset($data);
            return $val;
        }else{
            throw new ApiException('Invalid response format');
        }
    }

    private function send($method, $url, $headers, $body)
    {
        do{
            $response = $this->http->request(
                $method,
                $url,
                [
                    RequestOptions::HEADERS     => $headers,
                    RequestOptions::BODY        => $body,
                    RequestOptions::HTTP_ERRORS => false
                ]
            );
            $code = $response->getStatusCode();

            if ($code <= 302) {
                return $response;
            } elseif ($code !== self::THROTTLING_LIMIT_HTTP_CODE) {
                throw new ApiException('API response ' . $code . ': ' . $response->getBody());
            }
            sleep(0.5);
        }while($code === self::THROTTLING_LIMIT_HTTP_CODE);
    }
}