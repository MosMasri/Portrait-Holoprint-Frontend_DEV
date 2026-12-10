<?php

namespace App\Mail;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the shop owner that a customer sent a message through the contact page.
 */
class NewContactMessageReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contactMessage->email, $this->contactMessage->name)],
            subject: 'New contact request from '.$this->contactMessage->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.new-contact-message-received',
            with: [
                'adminUrl' => ContactMessageResource::getUrl('view', ['record' => $this->contactMessage], panel: 'admin'),
            ],
        );
    }
}
