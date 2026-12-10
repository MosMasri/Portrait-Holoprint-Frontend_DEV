<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Mail\HologramOrderReceived;
use App\Mail\NewContactMessageReceived;
use App\Mail\NewOrderReceived;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Faq;
use App\Models\HologramOrder;
use App\Models\HologramSize;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

Route::get('/alt', function () {
    return view('portrait', ['faqs' => Faq::query()->visibleOnWebsite()->get()]);
})->middleware('portrait.upload')->name('home');

Route::get('/', function () {
    return view('portraitCopy');
})->middleware('portrait.upload')->name('portrait.copy');

Route::view('/how-it-works', 'how-it-works')->name('how-it-works');

Route::view('/process', 'process')->name('process');

Route::get('/faq', function () {
    return view('faq', ['faqs' => Faq::query()->visibleOnWebsite()->get()]);
})->name('faq');

Route::view('/contact', 'contact')->name('contact');

Route::post('/contact', function () {
    $validated = request()->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        'message' => ['required', 'string', 'max:5000'],
    ], [
        'phone.regex' => 'Please enter a valid phone number.',
    ]);

    $contactMessage = ContactMessage::create($validated);

    if ($ownerAddress = config('mail.owner_address')) {
        rescue(fn () => Mail::to($ownerAddress)->send(new NewContactMessageReceived($contactMessage)));
    }

    return redirect()->route('contact')->with('contact_message_sent', true);
})->middleware('throttle:5,1')->name('contact.submit');

Route::get('/checkout', function () {
    if (! session()->has('portrait_upload')) {
        return redirect()->route('upload');
    }

    return view('checkout');
})->middleware('portrait.upload')->name('checkout');

Route::get('/checkout/payment', function () {
    if (! session()->has('portrait_upload')) {
        return redirect()->route('upload');
    }

    return view('payment', [
        'order' => Order::find(session('portrait_upload.order_id')),
        'paymentMethods' => PaymentMethod::cases(),
        'itemName' => 'Portrait hologram',
        'amountInCents' => Order::PRICE_IN_CENTS,
        'actionUrl' => route('checkout.complete'),
        'backUrl' => route('checkout'),
        'backLabel' => 'Back to your order',
    ]);
})->middleware('portrait.upload')->name('checkout.payment');

/**
 * Test payment: every payment succeeds until a real payment provider (Mollie / PayPal) is connected.
 */
Route::post('/checkout/complete', function () {
    if (! session()->has('portrait_upload')) {
        return redirect()->route('upload');
    }

    $validated = request()->validate([
        'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
    ], [
        'payment_method.required' => 'Choose how you want to pay.',
    ]);

    $portraitUpload = session('portrait_upload');

    $paths = $portraitUpload['paths'] ?? [$portraitUpload['path'] ?? null];
    $files = array_map(fn ($path) => Storage::disk('local')->path($path), array_filter($paths));

    if (count($files) === 0 || count(array_filter($files, 'is_file')) !== count($files)) {
        return redirect()->route('checkout')->with('api_error', 'The uploaded portrait is no longer available. Please upload it again.');
    }

    $apiUpload = null;

    if (config('services.holoprint.enabled')) {
        try {
            $request = Http::timeout(120)
                ->withHeaders(['X-API-Key' => config('services.holoprint.key')]);

            foreach ($files as $file) {
                $request = $request->attach(
                    'file',
                    fopen($file, 'r'),
                    basename($file),
                    ['Content-Type' => mime_content_type($file) ?: 'application/octet-stream'],
                );
            }

            $response = $request->post(rtrim(config('services.holoprint.url'), '/').'/api/videos');

            if ($response->successful()) {
                $apiUpload = $response->json();
            } else {
                report(new RuntimeException('Holoprint API returned HTTP '.$response->status()));
            }
        } catch (ConnectionException $exception) {
            report($exception);
        }
    }

    $portraitUpload['api'] = $apiUpload;

    $order = Order::find($portraitUpload['order_id'] ?? null);

    if ($order) {
        $order->update([
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
            'payment_method' => $validated['payment_method'],
            'api_response' => $apiUpload,
        ]);

        if ($ownerAddress = config('mail.owner_address')) {
            rescue(fn () => Mail::to($ownerAddress)->send(new NewOrderReceived($order)));
        }
    }

    $portraitUpload['payment_complete'] = true;

    session([
        'portrait_upload' => $portraitUpload,
        'payment_complete' => true,
        'video_submitted' => true,
        'api_ready' => $apiUpload !== null,
    ]);

    return redirect()->route('checkout.success');
})->middleware('portrait.upload')->name('checkout.complete');

Route::get('/checkout/success', function () {
    if (! session('payment_complete')) {
        return redirect()->route('upload');
    }

    return view('payment-success', [
        'order' => Order::find(session('portrait_upload.order_id')),
    ]);
})->name('checkout.success');

/**
 * The paid portrait order in the customer's session, which a hologram can be ordered for.
 */
$paidPortraitOrder = fn (): ?Order => session('payment_complete') ? Order::find(session('portrait_upload.order_id')) : null;

Route::get('/hologram', function () use ($paidPortraitOrder) {
    $order = $paidPortraitOrder();

    if (! $order) {
        return redirect()->route('upload');
    }

    if ($order->hasOrderedHologram()) {
        return redirect()->route('checkout.success');
    }

    $customer = $order->customer;

    return view('hologram-order', [
        'order' => $order,
        'hologramSizes' => HologramSize::query()->available()->get(),
        'details' => [
            'phone' => $customer?->phone,
            'address_line' => $customer?->address_line,
            'postal_code' => $customer?->postal_code,
            'city' => $customer?->city,
            ...session('hologram_checkout', []),
        ],
    ]);
})->name('hologram.create');

Route::post('/hologram', function () use ($paidPortraitOrder) {
    $order = $paidPortraitOrder();

    if (! $order) {
        return redirect()->route('upload');
    }

    if ($order->hasOrderedHologram()) {
        return redirect()->route('checkout.success');
    }

    $validated = request()->validate([
        'hologram_size_id' => ['required', Rule::exists('hologram_sizes', 'id')->where('is_available', true)],
        'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        'address_line' => ['required', 'string', 'max:255'],
        'postal_code' => ['required', 'string', 'max:20'],
        'city' => ['required', 'string', 'max:255'],
    ], [
        'hologram_size_id.required' => 'Choose a hologram size.',
        'hologram_size_id.exists' => 'This hologram size is no longer available. Please choose another size.',
        'phone.regex' => 'Please enter a valid phone number.',
    ]);

    session(['hologram_checkout' => [...$validated, 'hologram_size_id' => (int) $validated['hologram_size_id']]]);

    return redirect()->route('hologram.payment');
})->middleware('throttle:10,1')->name('hologram.store');

Route::get('/hologram/payment', function () use ($paidPortraitOrder) {
    $order = $paidPortraitOrder();

    if (! $order) {
        return redirect()->route('upload');
    }

    if ($order->hasOrderedHologram()) {
        return redirect()->route('checkout.success');
    }

    $hologramSize = HologramSize::query()->available()->find(session('hologram_checkout.hologram_size_id'));

    if (! $hologramSize) {
        return redirect()->route('hologram.create');
    }

    return view('payment', [
        'order' => $order,
        'paymentMethods' => PaymentMethod::cases(),
        'itemName' => 'Hologram '.$hologramSize->name,
        'amountInCents' => $hologramSize->price_in_cents,
        'actionUrl' => route('hologram.payment.complete'),
        'backUrl' => route('hologram.create'),
        'backLabel' => 'Back to your hologram',
    ]);
})->name('hologram.payment');

/**
 * Test payment: the hologram order is only saved once it has been paid.
 */
Route::post('/hologram/payment', function () use ($paidPortraitOrder) {
    $order = $paidPortraitOrder();

    if (! $order) {
        return redirect()->route('upload');
    }

    if ($order->hasOrderedHologram()) {
        return redirect()->route('checkout.success');
    }

    $validated = request()->validate([
        'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
    ], [
        'payment_method.required' => 'Choose how you want to pay.',
    ]);

    $hologramCheckout = session('hologram_checkout', []);
    $hologramSize = HologramSize::query()->available()->find($hologramCheckout['hologram_size_id'] ?? null);

    if (! $hologramSize) {
        return redirect()->route('hologram.create')->withErrors(['hologram_size_id' => 'This hologram size is no longer available. Please choose another size.']);
    }

    $contactDetails = Arr::only($hologramCheckout, ['phone', 'address_line', 'postal_code', 'city']);

    $customer = $order->customer ?? Customer::findOrCreateByEmail($order->email, $order->name);
    $customer->update($contactDetails);
    $order->update(['customer_id' => $customer->id]);

    $hologramOrder = HologramOrder::create([
        ...$contactDetails,
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'hologram_size_id' => $hologramSize->id,
        'size_name' => $hologramSize->name,
        'price_in_cents' => $hologramSize->price_in_cents,
        'name' => $customer->name,
        'email' => $customer->email,
        'status' => OrderStatus::Paid,
        'payment_method' => $validated['payment_method'],
        'paid_at' => now(),
    ]);

    session()->forget('hologram_checkout');

    if ($ownerAddress = config('mail.owner_address')) {
        rescue(fn () => Mail::to($ownerAddress)->send(new HologramOrderReceived($hologramOrder)));
    }

    return redirect()->route('checkout.success')->with('hologram_ordered', true);
})->middleware('throttle:10,1')->name('hologram.payment.complete');

/**
 * Forget the finished order in the session so the customer can start again with new photos.
 */
Route::post('/order/new', function () {
    session()->forget([
        'portrait_upload',
        'payment_complete',
        'video_submitted',
        'api_ready',
        'hologram_checkout',
    ]);

    return redirect()->route('upload');
})->name('order.new');

Route::get('/upload', function () {
    return view('upload');
})->name('upload');

Route::post('/upload', function () {
    $validated = request()->validate([
        'portrait_images' => ['required', 'array', 'min:1', 'max:3'],
        'portrait_images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10485760'],
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
    ], [
        'portrait_images.required' => 'Choose at least one portrait photo.',
        'portrait_images.max' => 'Choose no more than three portrait photos.',
        'portrait_images.*.mimes' => 'Portrait photos must be JPG, PNG or WEBP images.',
    ]);

    $uploads = $validated['portrait_images'];

    $paths = array_map(function ($upload) {
        return $upload->storeAs(
            'portrait-uploads',
            Str::uuid().'.'.$upload->extension(),
            'local',
        );
    }, $uploads);

    $customer = Customer::findOrCreateByEmail($validated['email'], $validated['name']);

    $orderDetails = [
        'customer_id' => $customer->id,
        'name' => $validated['name'],
        'email' => $validated['email'],
        'photo_paths' => $paths,
        'amount_in_cents' => Order::PRICE_IN_CENTS,
        'status' => OrderStatus::AwaitingPayment,
    ];

    $unpaidOrder = Order::query()
        ->whereKey(session('portrait_upload.order_id'))
        ->where('status', OrderStatus::AwaitingPayment)
        ->first();

    if ($unpaidOrder) {
        $unpaidOrder->update($orderDetails);
        $order = $unpaidOrder;
    } else {
        $order = Order::create($orderDetails);
    }

    session([
        'portrait_upload' => [
            'order_id' => $order->id,
            'path' => $paths[0],
            'paths' => $paths,
            'name' => $validated['name'],
            'email' => $validated['email'],
        ],
        'payment_complete' => false,
        'video_submitted' => false,
        'api_ready' => false,
    ]);

    return redirect()->route('checkout')->with('upload_received', true);

})->name('upload.submit');
