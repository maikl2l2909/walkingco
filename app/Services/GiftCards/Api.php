<?php

namespace App\Services\GiftCards;

use App\Services\HttpClient\Client;

class Api implements GiftCardsInterface
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function getGiftCards(array $params = [])
    {
        return $this->client->get('giftcards', $params);
    }
}