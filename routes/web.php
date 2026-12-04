<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

Route::get('/alt', function () {
    return view('portrait');
})->middleware('portrait.upload')->name('home');

Route::get('/', function () {
    return view('portraitCopy');
})->middleware('portrait.upload')->name('portrait.copy');

Route::view('/how-it-works', 'how-it-works')->name('how-it-works');

Route::view('/process', 'process')->name('process');

Route::view('/faq', 'faq')->name('faq');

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
        return redirect()->route('checkout')->with('api_error', 'The processing service is unavailable. Please try again shortly.');
    }

    if ($response->failed()) {
        return redirect()->route('checkout')->with('api_error', 'We could not send your video for processing. Please try again.');
    }

    $apiUpload = $response->json();
    $portraitUpload['api'] = $apiUpload;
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
        'portrait_images' => ['required_without_all:portrait_video,portrait_files', 'array', 'max:3'],
        'portrait_images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10485760'],
        'portrait_files' => ['nullable', 'array', 'max:3'],
        'portrait_files.*' => ['file', 'mimes:mp4,mov,jpg,jpeg,png,webp,bmp,tif,tiff', 'max:10485760'],
        'portrait_video' => ['required_without_all:portrait_images,portrait_files', 'nullable', 'file', 'mimes:mp4,mov', 'max:51200'],
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
    ]);

    $mediaFields = array_filter([
        $validated['portrait_images'] ?? null,
        $validated['portrait_files'] ?? null,
        $validated['portrait_video'] ?? null,
    ]);

    if (count($mediaFields) !== 1) {
        throw ValidationException::withMessages([
            'portrait_images' => 'Choose either one video or up to three images.',
        ]);
    }

    $uploads = $validated['portrait_images'] ?? $validated['portrait_files'] ?? [$validated['portrait_video']];
    $hasVideo = collect($uploads)->contains(fn ($upload) => str_starts_with($upload->getMimeType(), 'video/'));

    if ($hasVideo && count($uploads) > 1) {
        throw ValidationException::withMessages([
            'portrait_files' => 'Choose one video or up to three images, not both.',
        ]);
    }

    $paths = array_map(function ($upload) {
        return $upload->storeAs(
            'portrait-uploads',
            Str::uuid().'.'.$upload->extension(),
            'local',
        );
    }, $uploads);

    session([
        'portrait_upload' => [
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
