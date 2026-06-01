<?php

namespace Els\Shopify\Tests\Api;

use Els\Shopify\Api\Themes;
use Els\Shopify\RestInterface;

class ThemesTest extends \PHPUnit\Framework\TestCase
{
    private $api;

    protected function setUp()
    {
        parent::setUp();
        $this->api = $this->mockApi();
    }

    public function testGetMainThemeId()
    {
        $this->api->method('get')
            ->willReturn([(object)["id"=>1,"role"=>"main"],(object)["id"=>2,"role"=>"secondary"]]);
        $themesApi = new Themes($this->api);
        $id = $themesApi->getMainThemeId();
        $this->assertEquals(1,$id);
    }

    public function testFullySpecifiedIncludeSnippetCallShouldMakeTwoGetAndTwoPutApiCalls()
    {
        $this->api->expects($this->at(0))
            ->method('get')
            ->willReturn([(object)["id"=>1,"role"=>"main"],(object)["id"=>2,"role"=>"secondary"]]);
        $this->api->expects($this->at(1))
            ->method('get')
            ->willReturn((object)["id"=>2,"value"=>"template content"]);
        $this->api->expects($this->at(2))
            ->method('put')
            ->willReturn((object)["id"=>3,"value"=>"template backup"]);
        $this->api->expects($this->at(3))
            ->method('put')
            ->willReturn((object)["id"=>2,"value"=>"template content with the snippet included"]);
        $themesApi = new Themes($this->api);
        $themesApi->includeSnippetBefore(
            'layouts/theme.liquid',
            'snippet_name',
            '</body>',
            'layouts/backup_theme.liquid'
        );
    }

    private function mockApi()
    {
        return $this->getMockForAbstractClass(RestInterface::class);
    }
}