<?php

namespace Els\Shopify\Tests;

use Els\Shopify\Config;

class ConfigTest extends \PHPUnit\Framework\TestCase
{
    public function testInitialParameters()
    {
        $config = new Config(['domain'=>'test']);
        $this->assertEquals($config->get('domain'),'test');
    }

    public function testUndefinedParameterCallShouldThrowAnException()
    {
        $config = new Config([]);
        $this->expectException(\RuntimeException::class);
        $config->get('domain');
    }

    public function testSetter()
    {
        $config = new Config(['domain'=>'test']);
        $config->set('domain','test2');
        $this->assertEquals($config->get('domain'),'test2');
    }
}