<?php

use App\Enums\OrderStatus;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    ContactMessage::create($validated);

    return redirect()->route('contact')->with('contact_message_sent', true);
})->middleware('throttle:5,1')->name('contact.submit');

Route::get('/checkout', function () {
    if (! session()->has('portrait_upload')) {
        return redirect()->route('upload');
    }

    return view('checkout');
})->middleware('portrait.upload')->name('checkout');

Route::post('/checkout/complete', function () {
    if (! session()->has('portrait_upload')) {
        return redirect()->route('upload');
    }

    $portraitUpload = session('portrait_upload');

    $paths = $portraitUpload['paths'] ?? [$portraitUpload['path'] ?? null];
    $files = array_map(fn ($path) => Storage::disk('local')->path($path), array_filter($paths));

    if (count($files) === 0 || count(array_filter($files, 'is_file')) !== count($files)) {
        return redirect()->route('checkout')->with('api_error', 'The uploaded portrait is no longer available. Please upload it again.');
    }

    $aiUnavailableMessage = 'Our AI model is not working at the moment. Please come back later.';

    if (! config('services.holoprint.enabled')) {
        return redirect()->route('checkout')->with('api_error', $aiUnavailableMessage);
    }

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
    } catch (ConnectionException) {
        return redirect()->route('checkout')->with('api_error', $aiUnavailableMessage);
    }

    if ($response->failed()) {
        return redirect()->route('checkout')->with('api_error', $aiUnavailableMessage);
    }

    $apiUpload = $response->json();
    $portraitUpload['api'] = $apiUpload;

    Order::query()->whereKey($portraitUpload['order_id'] ?? null)->update([
        'status' => OrderStatus::Paid,
        'paid_at' => now(),
        'api_response' => $apiUpload,
    ]);
    $portraitUpload['payment_complete'] = true;

    session([
        'portrait_upload' => $portraitUpload,
        'payment_complete' => true,
        'video_submitted' => true,
        'api_ready' => true,
    ]);

    return redirect()->route('upload')->with('payment_complete', true);
})->middleware('portrait.upload')->name('checkout.complete');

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

    $orderDetails = [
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
