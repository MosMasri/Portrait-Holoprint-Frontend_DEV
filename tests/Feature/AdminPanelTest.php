<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/orders')->assertRedirect('/admin/login');
    }

    public function test_the_admin_panel_shows_the_website_logo(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('images/dutch-holographic-laboratory-4.jpg', false)
            ->assertSee('Dutch Holographic Laboratory')
            ->assertDontSee('<title>Login - Laravel', false);
    }

    public function test_an_admin_can_see_the_orders(): void
    {
        $orders = Order::factory()->count(2)->create();

        $this->actingAs(User::factory()->create());

        $this->get('/admin/orders')->assertOk();

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords($orders);
    }

    public function test_an_admin_can_view_an_order(): void
    {
        $order = Order::factory()->paid()->create(['name' => 'Ada Lovelace']);

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertOk()
            ->assertSee('Ada Lovelace');
    }

    public function test_an_admin_can_change_the_status_of_an_order(): void
    {
        $order = Order::factory()->paid()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm([
                'status' => OrderStatus::InProduction->value,
                'admin_notes' => 'Photos look great.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::InProduction, $order->status);
        $this->assertSame('Photos look great.', $order->admin_notes);
    }

    public function test_an_admin_can_delete_an_order_from_the_table_and_its_photos_are_removed(): void
    {
        Storage::fake('local');
        $order = Order::factory()->create(['photo_paths' => ['portrait-uploads/front.jpg']]);
        $otherOrder = Order::factory()->create();
        Storage::disk('local')->put('portrait-uploads/front.jpg', 'photo');

        $this->actingAs(User::factory()->create());

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('delete')->table($order))
            ->assertCanNotSeeTableRecords([$order])
            ->assertCanSeeTableRecords([$otherOrder]);

        $this->assertModelMissing($order);
        Storage::disk('local')->assertMissing('portrait-uploads/front.jpg');
    }

    public function test_an_admin_can_delete_an_order_from_the_order_page(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('delete')
            ->assertRedirect('/admin/orders');

        $this->assertModelMissing($order);
    }

    public function test_an_upload_creates_an_order_that_is_marked_paid_after_payment(): void
    {
        Storage::fake('local');
        config(['services.holoprint.enabled' => true]);
        Http::fake(['*/api/videos' => Http::response(['id' => 'test-upload'], 201)]);

        $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->image('front.jpg')],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ])->assertRedirect(route('checkout'));

        $order = Order::sole();
        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
        $this->assertSame('ada@example.com', $order->email);
        $this->assertSame(Order::PRICE_IN_CENTS, $order->amount_in_cents);
        $this->assertCount(1, $order->photo_paths);

        $this->post(route('checkout.complete'), ['payment_method' => 'ideal'])->assertRedirect(route('checkout.success'));

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(PaymentMethod::Ideal, $order->payment_method);
        $this->assertSame(['id' => 'test-upload'], $order->api_response);
    }

    public function test_uploading_again_before_payment_updates_the_same_order(): void
    {
        Storage::fake('local');

        foreach (['first.jpg', 'second.jpg'] as $fileName) {
            $this->post(route('upload.submit'), [
                'portrait_images' => [UploadedFile::fake()->image($fileName)],
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
            ]);
        }

        $this->assertSame(1, Order::count());
    }
}
