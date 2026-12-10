<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_each_header_page_has_its_own_route(): void
    {
        $this->get(route('how-it-works'))->assertOk()->assertSee('From your photo', false)->assertDontSee('Questions &amp;', false);
        $this->get(route('process'))->assertOk()->assertSee('Reserve your slot')->assertDontSee('From your photo');
        $this->get(route('faq'))->assertOk()->assertSee('What kind of photos should I send?')->assertDontSee('Reserve your slot');
    }

    public function test_checkout_links_back_to_the_upload_page(): void
    {
        session(['portrait_upload' => ['path' => 'portrait-uploads/front.jpg']]);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('href="'.route('upload').'"', false)
            ->assertSee('Back to your photos');
    }

    public function test_a_video_upload_is_rejected(): void
    {
        Storage::fake('local');

        $response = $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->create('portrait.mp4', 10, 'video/mp4')],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $response->assertSessionHasErrors('portrait_images.0');
        $this->assertNull(session('portrait_upload'));
    }

    public function test_photos_are_uploaded_before_payment_and_marked_ready_after_payment(): void
    {
        Storage::fake('local');
        config(['services.holoprint.enabled' => true]);
        Http::fake(['*/api/videos' => Http::response(['id' => 'test-video'], 201)]);

        $uploadResponse = $this->post(route('upload.submit'), [
            'portrait_images' => [
                UploadedFile::fake()->image('front.jpg'),
                UploadedFile::fake()->image('side.png'),
            ],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $uploadResponse->assertRedirect(route('checkout'));
        $portraitUpload = session('portrait_upload');
        Storage::disk('local')->assertExists($portraitUpload['path']);

        $paymentResponse = $this->post(route('checkout.complete'), ['payment_method' => 'paypal']);

        $paymentResponse->assertRedirect(route('checkout.success'));
        $this->assertTrue(session('payment_complete'));
        $this->assertTrue(session('video_submitted'));
        $this->assertTrue(session('api_ready'));
        $this->assertTrue(session('portrait_upload.payment_complete'));
        Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:8001/api/videos'
            && $request->hasHeader('X-API-Key'));
    }

    public function test_the_confirm_payment_button_leads_to_the_test_payment_page(): void
    {
        Storage::fake('local');

        $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->image('front.jpg')],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee(route('checkout.payment'), false);

        $this->get(route('checkout.payment'))
            ->assertOk()
            ->assertSee('Test mode')
            ->assertSee('iDEAL')
            ->assertSee('PayPal')
            ->assertSee('Credit card')
            ->assertSee('Order #'.Order::sole()->id);
    }

    public function test_a_test_payment_succeeds_and_shows_the_hologram_page_while_the_ai_model_is_switched_off(): void
    {
        Storage::fake('local');
        Http::fake();
        config(['services.holoprint.enabled' => false]);

        $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->image('front.jpg')],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $this->post(route('checkout.complete'), ['payment_method' => 'ideal'])
            ->assertRedirect(route('checkout.success'));

        $this->get(route('checkout.success'))
            ->assertOk()
            ->assertSee('Payment')
            ->assertSee('successful')
            ->assertSee('with iDEAL')
            ->assertSee('Your hologram is being prepared');

        $order = Order::sole();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(PaymentMethod::Ideal, $order->payment_method);
        $this->assertNull($order->api_response);
        $this->assertTrue(session('payment_complete'));
        Http::assertNothingSent();
    }

    public function test_a_failing_ai_api_does_not_block_the_payment(): void
    {
        Storage::fake('local');
        config(['services.holoprint.enabled' => true]);
        Http::fake(['*/api/videos' => Http::response(['error' => 'down'], 500)]);

        $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->image('front.jpg')],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $this->post(route('checkout.complete'), ['payment_method' => 'creditcard'])
            ->assertRedirect(route('checkout.success'));

        $this->assertSame(OrderStatus::Paid, Order::sole()->status);
        $this->assertFalse(session('api_ready'));
    }

    public function test_a_payment_method_must_be_chosen(): void
    {
        Storage::fake('local');

        $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->image('front.jpg')],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $this->post(route('checkout.complete'), ['payment_method' => 'bitcoin'])
            ->assertSessionHasErrors('payment_method');

        $this->assertSame(OrderStatus::AwaitingPayment, Order::sole()->status);
    }

    public function test_the_success_page_needs_a_payment(): void
    {
        $this->get(route('checkout.success'))->assertRedirect(route('upload'));
    }

    public function test_a_paid_upload_cannot_be_submitted_for_payment_again(): void
    {
        session([
            'portrait_upload' => [
                'path' => 'portrait-uploads/portrait.mp4',
                'payment_complete' => true,
            ],
            'payment_complete' => true,
            'video_submitted' => true,
        ]);

        $this->get(route('checkout'))->assertRedirect(route('checkout.success'));
        $this->get(route('checkout.payment'))->assertRedirect(route('checkout.success'));
        $this->post(route('checkout.complete'), ['payment_method' => 'ideal'])->assertRedirect(route('checkout.success'));
    }

    public function test_checkout_requires_a_video_upload(): void
    {
        $response = $this->get(route('checkout'));

        $response->assertRedirect(route('upload'));
    }
}
