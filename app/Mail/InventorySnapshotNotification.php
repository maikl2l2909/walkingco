<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Config\Repository;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class InventorySnapshotNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $messageBody;
    /**
     * @var bool
     */
    private $sendToShipheroSupport;

    /**
     * Create a new message instance.
     *
     * @param string $messageBody
     * @param bool   $sendToShipheroSupport
     */
    public function __construct(string $messageBody, bool $sendToShipheroSupport = false)
    {
        $this->messageBody = $messageBody;
        $this->sendToShipheroSupport = $sendToShipheroSupport;
    }

    /**
     * Build the message.
     *
     * @param Repository $config
     *
     * @return $this
     */
    public function build(Repository $config)
    {
        $mainAddress = explode(',', $config->get('mail.shiphero.snapshot_mail_list'));
        $this->to($mainAddress);

        if ($this->sendToShipheroSupport) {
            $shipheroSupportAddress = explode(',', $config->get('mail.shiphero.support_address'));
            $this->cc($shipheroSupportAddress);
        }

        return $this->from($config->get('mail.from.address'))
            ->view('emails.shiphero.snapshot_notification');
    }
}
