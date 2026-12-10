<?php

namespace Tests\Feature;

use App\Mail\NewContactMessageReceived;
use App\Mail\NewOrderReceived;
use App\Models\ContactMessage;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.owner_address' => 'owner@example.com']);
    }

    public function test_the_owner_gets_an_email_for_a_new_contact_request(): void
    {
        Mail::fake();

        $this->post(route('contact.submit'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'message' => 'Can I send a photo with two people?',
        ])->assertRedirect(route('contact'));

        Mail::assertSent(NewContactMessageReceived::class, function (NewContactMessageReceived $mail): bool {
            return $mail->hasTo('owner@example.com')
                && $mail->hasReplyTo('ada@example.com')
                && $mail->contactMessage->is(ContactMessage::sole());
        });
    }

    public function test_the_owner_gets_an_email_when_an_order_is_paid(): void
    {
        Mail::fake();
        Storage::fake('local');
        config(['services.holoprint.enabled' => false]);

        $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->image('front.jpg')],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        Mail::assertNothingSent();

        $this->post(route('checkout.complete'), ['payment_method' => 'paypal'])
            ->assertRedirect(route('checkout.success'));

        Mail::assertSent(NewOrderReceived::class, function (NewOrderReceived $mail): bool {
            return $mail->hasTo('owner@example.com')
                && $mail->hasReplyTo('ada@example.com')
                && $mail->order->is(Order::sole());
        });
    }

    public function test_no_email_is_sent_when_no_owner_address_is_set(): void
    {
        Mail::fake();
        config(['mail.owner_address' => null]);

        $this->post(route('contact.submit'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'message' => 'Hello!',
        ])->assertSessionHasNoErrors();

        Mail::assertNothingSent();
    }

    public function test_the_order_email_shows_the_order_details(): void
    {
        $order = Order::factory()->paid()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);

        $mail = new NewOrderReceived($order);

        $mail->assertHasSubject('New order #'.$order->id.' from Ada Lovelace');
        $mail->assertSeeInHtml('ada@example.com');
        $mail->assertSeeInHtml('€350,00', false);
        $mail->assertSeeInHtml('/admin/orders/'.$order->id);
    }

    public function test_the_contact_email_shows_the_message(): void
    {
        $contactMessage = ContactMessage::factory()->create([
            'name' => 'Ada Lovelace',
            'message' => 'Is shipping included?',
        ]);

        $mail = new NewContactMessageReceived($contactMessage);

        $mail->assertHasSubject('New contact request from Ada Lovelace');
        $mail->assertSeeInHtml('Is shipping included?');
        $mail->assertSeeInHtml('/admin/contact-messages/'.$contactMessage->id);
    }

    public function test_a_failing_mail_server_does_not_break_the_contact_form(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Mail server down'));

        $this->post(route('contact.submit'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'message' => 'Hello!',
        ])->assertRedirect(route('contact'))->assertSessionHas('contact_message_sent');

        $this->assertSame(1, ContactMessage::count());
    }
}
