<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Config\Repository;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class ShipheroNotification extends Mailable
{
    use Queueable, SerializesModels;
    public $messages;
    /**
     * @var bool
     */
    private $shipheroSendStatus;

    /**
     * Create a new message instance.
     *
     * @param array|string $messages
     * @param bool  $shipheroSendStatus
     */
    public function __construct($messages, bool $shipheroSendStatus = false)
    {
        if (is_array($messages)) {
            $this->messages = $messages;
        } else {
            $this->messages = [$messages];
        }
        $this->shipheroSendStatus = $shipheroSendStatus;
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
        $mainAddress = $config->get('app.shiphero_notification_mail_addresses');
        $this->to($mainAddress);

        if ($this->shipheroSendStatus) {
            $shipheroSupportAddress = $config->get('app.shiphero_notification_mail_support_addresses');
            $this->cc($shipheroSupportAddress);
        }

        return $this->from($config->get('mail.from.address'))
            ->view('emails.shiphero.failed');
    }
}
