<?php

namespace App\Http\Controllers\Api;

use App\Services\GiftCards\GiftCardsInterface;
use App\Services\Logger\GiftCard as Logger;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class GiftCardsController extends Controller
{
    /**
     * @var Request
     */
    private $request;
    /**
     * @var Logger
     */
    private $log;
    /**
     * @var GiftCardsInterface
     */
    private $giftCard;

    /**
     * GiftCardsController constructor.
     *
     * @param Request           $request
     * @param GiftCardsInterface $giftCard
     * @param Logger            $log
     */
    public function __construct(Request $request, GiftCardsInterface $giftCard, Logger $log)
    {
        $this->request = $request;
        $this->giftCard = $giftCard;
        $this->log = $log;
    }

    public function index()
    {
        try {
            $response = $this->giftCard->getGiftCards($this->request->all());
            return response()->json([
                'data' => $response->data
            ]);
        } catch (\Exception $exception) {
        	$this->log->error('Getting Gift Cards failed', [
        	    'error' => $exception->getMessage()
            ]);

        	return response()->json([
        	    'error' => 'Getting Gift cards failed',
                'message' => $exception->getMessage(),
            ], 500);
        }
    }
}
