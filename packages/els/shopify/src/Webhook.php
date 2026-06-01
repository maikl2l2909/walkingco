<?php
namespace Els\Shopify;

use Illuminate\Http\Request;

class Webhook
{
    private $secret;

    private $request;

    public function __construct(Request $request, $secret)
    {
        $this->request = $request;
        $this->secret = $secret;
    }

    public function getDomain()
    {
        return $this->request->header('X-SHOPIFY-SHOP-DOMAIN');
    }

    public function getTopic()
    {
        return $this->request->header('X-SHOPIFY-TOPIC');
    }

    public function getHmac()
    {
        return $this->request->header('X-SHOPIFY-HMAC-SHA256');
    }

    public function getData()
    {
        return json_decode($this->request->getContent());
    }

    public function verify()
    {
        $calculatedHmac = trim( base64_encode( hash_hmac(
            "sha256",
            $this->request->getContent(),
            $this->secret,
            true
        ) ) );
        return ( ( $this->getHmac() == $calculatedHmac ) ? $calculatedHmac : false );
    }
}