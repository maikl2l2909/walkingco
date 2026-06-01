<?php
namespace Els\Shopify;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\RequestOptions;

class Oauth
{
    private $domain;

    private $config;

    private $http;

    public function __construct(ClientInterface $http, ConfigInterface $config, $domain = null)
    {
        $this->http = $http;
        $this->config = $config;
        if($domain){
            $this->setDomain($domain);
        }
    }

    public function setDomain(string $domain)
    {
        $this->domain = $domain;
    }

    public function getDomain()
    {
        return $this->domain;
    }

    public function getAppInstallUrl($redirectUri)
    {
        if(!$this->getDomain())
            throw new \RuntimeException('Domain is undefined');
        return "https://{$this->domain}/admin/oauth/authorize?client_id={$this->config->get('api_key')}".
            "&scope={$this->config->get('api_scope')}".'&redirect_uri='.$redirectUri;
    }

    public function getAppInstallSnippet($redirectUri)
    {
        $url = $this->getAppInstallUrl($redirectUri);
        return "<html><head></head><body><script>if(window.top){window.top.location.href='$url'}else{window.location.href='$url'}</script></body></html>";
    }

    private function getAppTokenUrl()
    {
        if(!$this->getDomain())
            throw new \RuntimeException('Domain is undefined');
        return "https://{$this->domain}/admin/oauth/access_token";
    }

    public function getToken( $code )
    {
        $params = [
            'client_id' => $this->config->get('api_key'),
            'client_secret' => $this->config->get('api_secret'),
            'code' => $code
        ];
        $response = $this->http->request(
            'POST',
            $this->getAppTokenUrl(),
            [
                RequestOptions::BODY        => json_encode($params),
                RequestOptions::HTTP_ERRORS => false
            ]
        );
        $code = $response->getStatusCode();
        if ($code <= 302) {
            $decoded = json_decode( $response->getBody());
            if(!empty($decoded->access_token)){
                return $decoded->access_token;
            }else{
                throw new \RuntimeException('Invalid access token response format ' . $code . ': ' . $response->getBody());
            }
        }else{
            throw new \RuntimeException('Getting access token error ' . $code . ': ' . $response->getBody());
        }
    }
}