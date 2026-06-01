<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReviewCreatedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $messageBody;
    public $review;

    /**
     * Create a new message instance.
     *
     * @param string $message
     * @param array  $review
     */
    public function __construct(string $message, $review)
    {
        $this->messageBody = $message;
        $this->review = $review;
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
        $mainAddress = explode(',', $config->get('app.reviews_emails'));
        $this->to($mainAddress)
            ->subject('New review created');

        return $this->from($config->get('mail.from.address'))
            ->view('emails.reviews.notification');
    }
}
