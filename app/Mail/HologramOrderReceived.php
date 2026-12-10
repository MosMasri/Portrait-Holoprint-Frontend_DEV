<?php

namespace App\Mail;

use App\Filament\Resources\HologramOrders\HologramOrderResource;
use App\Models\HologramOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the shop owner that a customer paid for a physical hologram.
 */
class HologramOrderReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public HologramOrder $hologramOrder) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->hologramOrder->email, $this->hologramOrder->name)],
            subject: 'Hologram paid: '.$this->hologramOrder->size_name.' for '.$this->hologramOrder->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.hologram-order-received',
            with: [
                'adminUrl' => HologramOrderResource::getUrl('view', ['record' => $this->hologramOrder], panel: 'admin'),
            ],
        );
    }
}
