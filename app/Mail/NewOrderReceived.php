<?php

namespace App\Mail;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the shop owner that a customer has paid for an order.
 */
class NewOrderReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->order->email, $this->order->name)],
            subject: 'New order #'.$this->order->id.' from '.$this->order->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.new-order-received',
            with: [
                'adminUrl' => OrderResource::getUrl('view', ['record' => $this->order], panel: 'admin'),
            ],
        );
    }
}
