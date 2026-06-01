<?php

namespace Els\Shopify\Tests;

use Els\Shopify\Oauth;
use GuzzleHttp\ClientInterface;
use Els\Shopify\ConfigInterface;
use Psr\Http\Message\ResponseInterface;

class OauthTest extends \PHPUnit\Framework\TestCase
{
    private $http;

    private $config;

    private $domain = 'test.myshopify.com';

    protected function setUp()
    {
        parent::setUp();
        $this->config = $this->mockConfig();
        $this->http = $this->mockClient();
    }

    public function testSetDomain()
    {
        $oauth = new Oauth($this->http,$this->config,$this->domain);
        $this->assertEquals($this->domain, $oauth->getDomain());
    }

    public function testInstallUrlShouldContainStoreDomain()
    {
        $oauth = new Oauth($this->http,$this->config,$this->domain);
        $installUrl = $oauth->getAppInstallUrl('https://test.com');
        $this->assertContains($this->domain,$installUrl);
    }

    public function testInstallSnippetShouldContainJsRedirect()
    {
        $oauth = new Oauth($this->http,$this->config,$this->domain);
        $url = 'https://test.com';
        $installUrl = $oauth->getAppInstallSnippet($url);
        $this->assertContains("location.href=",$installUrl);
    }

    public function testGetEmptyTokenResponseShouldThrowAnException()
    {
        $responseStub = $this->mockResponse();
        $responseStub->method('getBody')
            ->willReturn('');
        $this->http->method('request')
            ->willReturn($responseStub);
        $oauth = new Oauth($this->http,$this->config,$this->domain);
        $this->expectException(\RuntimeException::class);
        $oauth->getToken('test');
    }

    public function testValidTokenResponseShouldReturnAString()
    {
        $token = '123123';
        $responseStub = $this->mockResponse();
        $responseStub->method('getBody')
            ->willReturn('{"access_token":"'.$token.'"}');
        $this->http->method('request')
            ->willReturn($responseStub);
        $oauth = new Oauth($this->http,$this->config,$this->domain);
        $result = $oauth->getToken('test');
        $this->assertEquals($token,$result);
    }

    private function mockClient()
    {
        return $this->getMockBuilder(ClientInterface::class)
            ->getMock();
    }

    private function mockConfig()
    {
        $config = $this->getMockBuilder(ConfigInterface::class)
            ->disableOriginalConstructor()
            ->getMock();
        $config->method('get')
            ->willReturnMap(
                [
                    ['api_key','1312312312'],
                    ['api_secret','efwfeffewfew'],
                    ['api_scope','read_products'],
                ]
            );
        return $config;
    }

    private function mockResponse()
    {
        return $this->createMock(ResponseInterface::class);
    }
}