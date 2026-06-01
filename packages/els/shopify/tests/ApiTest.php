<?php

namespace Els\Shopify\Tests;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\RequestOptions;
use Els\Shopify\ConfigInterface;
use Els\Shopify\Api;
use Els\Shopify\Exception\ApiException;
use Psr\Http\Message\ResponseInterface;

class ApiTest extends \PHPUnit\Framework\TestCase
{
    private $http;

    private $config;

    private $domain = 'site.myshopify.com';

    private $token = '3127t361t31dehwdew';

    protected function setUp()
    {
        parent::setUp();
        $this->config = $this->mockConfig();
        $this->http = $this->mockClient();
    }

    public function testApiUrlAndMethod()
    {
        $responseStub = $this->mockResponse();
        $responseStub->method('getBody')
            ->willReturn('{"id":123}');
        $this->http->expects($this->once())
            ->method('request')
            ->with(
                $this->equalTo('GET'),
                $this->equalTo('https://'.$this->domain.'/admin/shop.json'),
                $this->anything()
            )
            ->willReturn($responseStub);
        $api = new Api($this->http,$this->config);
        $api->get('shop');
    }

    public function testEmptyResponseShouldThrowAnException()
    {
        $responseStub = $this->mockResponse();
        $responseStub->method('getBody')
            ->willReturn('');
        $this->http->method('request')
            ->willReturn($responseStub);
        $api = new Api($this->http,$this->config);
        $this->expectException(ApiException::class);
        $api->get('shop');
    }

    public function testListResponse()
    {
        $data = '{"products":[{"id":123}]}';
        $responseStub = $this->mockResponse();
        $responseStub->method('getBody')
            ->willReturn($data);
        $this->http->method('request')
            ->willReturn($responseStub);
        $api = new Api($this->http,$this->config);
        $response = $api->get('products');
        $this->assertEquals(json_decode($data)->products,$response);
    }

    public function testSingleResponse()
    {
        $data = '{"product":{"id":123}}';
        $responseStub = $this->mockResponse();
        $responseStub->method('getBody')
            ->willReturn($data);
        $this->http->method('request')
            ->willReturn($responseStub);
        $api = new Api($this->http,$this->config);
        $response = $api->get('product/123');
        $this->assertEquals(json_decode($data)->product,$response);
    }


    public function testErrorResponse()
    {
        $responseStub = $this->mockResponse();
        $responseStub->method('getStatusCode')
            ->willReturn(401);
        $this->http->method('request')
            ->willReturn($responseStub);
        $api = new Api($this->http,$this->config);
        $this->expectException(ApiException::class);
        $api->delete('shop');
    }

    public function testPostBodyShouldBeEncoded()
    {
        $params = ['product'=>['id'=>123]];
        $responseStub = $this->mockResponse();
        $responseStub->method('getBody')
            ->willReturn('{}');
        $this->http->expects($this->once())
            ->method('request')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->callback(function($subject) use ($params) {
                    return !empty($subject[RequestOptions::BODY]) && $subject[RequestOptions::BODY] === json_encode($params);
                })
            )
            ->willReturn($responseStub);
        $api = new Api($this->http,$this->config);
        $api->post('products/123',$params);
    }

    public function testThrottlingLimitReachedShouldMakeASecondCall()
    {
        $firstResponseStub = $this->mockResponse();
        $firstResponseStub->method('getStatusCode')
            ->willReturn(429);
        $secondResponseStub = $this->mockResponse();
        $secondResponseStub->method('getBody')
            ->willReturn('{}');
        $this->http->expects($this->at(0))
            ->method('request')
            ->willReturn($firstResponseStub);
        $this->http->expects($this->at(1))
            ->method('request')
            ->willReturn($secondResponseStub);
        $api = new Api($this->http,$this->config);
        $api->get('shop');
    }

    public function testBodyShouldBeEmptyForGetCalls()
    {
        $responseStub = $this->mockResponse();
        $responseStub->method('getBody')
            ->willReturn('{}');
        $this->http->expects($this->at(0))
            ->method('request')
            ->willReturn($responseStub);
        $this->http->expects($this->at(1))
            ->method('request')
            ->with(
                $this->equalTo('GET'),
                $this->anything(),
                $this->callback(function($subject){
                    return empty($subject[RequestOptions::BODY]);
                })
            )
            ->willReturn($responseStub);
        $api = new Api($this->http,$this->config);
        $api->post('products',[]);
        $api->get('products');
    }

    public function testSetCredentialsShouldChangeConfig()
    {
        $config = $this->createMock(ConfigInterface::class);
        $config->expects($this->at(0))
            ->method('set')
            ->with(
                $this->equalTo('domain'),
                $this->equalTo($this->domain)
            );
        $config->expects($this->at(1))
            ->method('set')
            ->with(
                $this->equalTo('token'),
                $this->equalTo($this->token)
            );
        $api = new Api($this->http,$config);
        $api->setCredentials($this->domain,$this->token);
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
                    ['domain',$this->domain],
                    ['token',$this->token],
                ]
            );
        return $config;
    }

    private function mockResponse()
    {
        return $this->createMock(ResponseInterface::class);
    }
}