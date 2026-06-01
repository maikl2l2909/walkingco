<?php

namespace App\Console\Commands\Shiphero;

use App\Mail\ShipheroNotification;
use App\Models\ShipheroSyncBatch;
use App\Services\Shiphero;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Log;

class CheckStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:check-sync-status';
    private $shiphero;

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get status of inventory sync batch';

    /**
     * Create a new command instance.
     *
     * @param Shiphero $shiphero
     */
    public function __construct(Shiphero $shiphero)
    {
        parent::__construct();
        $this->shiphero = $shiphero;
    }

    /**
     * Execute the console command.
     *
     * @param Mailer $mail
     *
     * @return mixed
     */
    public function handle(Mailer $mail)
    {
        $shipheroSyncBatches = ShipheroSyncBatch::select('id', 'sync_id', 'file_url', 'warehouse_id', 'created_at')
            ->where('status', '=', 'pending')
            ->get();

        $timeLimitMin = Carbon::now()->subHours(3)->toDateTimeString();
        $timeLimitMax = Carbon::now()->subHours(4)->toDateTimeString();

        foreach ($shipheroSyncBatches as $item) {
            try {
                if (empty($item->sync_id)) {
                    $syncStatuses = $this->shiphero->getInventorySyncStatuses($item->warehouse_id);
                    if ( ! empty($syncStatuses)) {
                        foreach ($syncStatuses as $status) {
                            if ($status['node']['url'] === $item->file_url) {
                                $item->sync_id = $status['node']['id'];
                                switch ($status['node']['status']) {
                                    case 'aborted':
                                        $item->status = 'failed';
                                        $item->message = 'Inventory_sync was aborted';
                                        break;
                                    case 'pending':
                                        $message = 'The inventory sync process is in pending state for more than 3 hours. Sync_id: ' . $item->sync_id . ', file_url: ' .$item->file_url. '; ' . $status['node']['error'];
                                        if($timeLimitMin > $item->created_at && $item->created_at > $timeLimitMax) {
                                            $mail->send(new ShipheroNotification($message, true));
                                        }
                                        break;
                                    case 'error_all':
                                    case 'error_partial':
                                    case 'error_unknown':
                                    case 'error':
                                        $item->status  = 'failed';
                                        $item->message = $status['node']['error'];
                                        $message = 'Inventory sync failed. Sync_id: ' . $item->sync_id . ', file_url: ' .$item->file_url. '; ' . $status['node']['error'];
                                        $mail->send(new ShipheroNotification($message, true));
                                        break;
                                    case 'success':
                                        $item->status = 'completed';
                                        $message = 'Inventory sync was successfully processed. Sync_id: ' . $item->sync_id . ', file_url: ' .$item->file_url. ';';
                                        $mail->send(new ShipheroNotification($message));
                                }
                                $item->save();
                            }
                        }
                    }
                    continue;
                }

                $syncStatus = $this->shiphero->getInventorySyncStatus($item->sync_id);
                if ( ! empty($syncStatus)) {
                    switch ($syncStatus['status']) {
                        case 'aborted':
                            $item->status = 'failed';
                            $item->message = 'Inventory_sync was aborted';
                            break;
                        case 'pending':
                            $message = 'Waiting for sync status more than three hours. Sync_id: ' . $item->sync_id . ', file_url: ' .$item->file_url. '; ' . $syncStatus['error'];
                            if($timeLimitMin > $item->created_at && $item->created_at > $timeLimitMax) {
                                $mail->send(new ShipheroNotification($message, true));
                            }
                            break;
                        case 'error_unknown':
                        case 'error_all':
                        case 'error_partial':
                        case 'error':
                            $item->status  = 'failed';
                            $item->message = $syncStatus['error'];
                            $message = 'Inventory sync failed. Sync_id: ' . $item->sync_id . ', file_url: ' .$item->file_url. '; ' . $syncStatus['error'];
                            $mail->send(new ShipheroNotification($message, true));
                            break;
                        case 'success':
                            $item->status = 'completed';
                            $message = 'Inventory sync was successfully processed. Sync_id: ' . $item->sync_id . ', file_url: ' .$item->file_url. ';';
                            $mail->send(new ShipheroNotification($message));
                    }
                    $item->save();
                }
            } catch (\Exception $exception) {
                $message = 'Status updating failed: sync_id: ' . $item->sync_id . ', file_url: ' .$item->file_url. '. ' . $exception->getMessage();
                $mail->send(new ShipheroNotification($message, true));
                Log::error($message);
            }
        }
    }
}
