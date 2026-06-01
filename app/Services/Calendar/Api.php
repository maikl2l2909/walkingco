<?php

namespace App\Services\Calendar;

use App\Services\HttpClient\Client;

class Api implements CalendarInterface
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function getCalendarSales(array $params = [])
    {
        return $this->client->get('sales', $params);
    }
}