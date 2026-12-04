<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve your portrait hologram</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @include('components.header')
    <main class="flow-page">
        <a class="text-link back-link" href="{{ route('upload') }}"><span>←</span> Back to your photos</a>
        <div class="flow-intro">
            <p class="eyebrow">Step 02 / Reserve your production slot</p>
            <h1>Turn your portrait<br><em>into light.</em></h1>
            <p>Your portrait is securely stored. Pay €350 to reserve production; it will be ready for the production API afterward.</p>
        </div>
        <div class="checkout-layout">
            <section class="flow-panel">
                @if (session('upload_received'))
                <div class="success-message" role="status">Portrait received and securely stored. Complete payment to continue.</div>
                @endif
                @if (session('api_error'))
                <div class="success-message" role="alert">{{ session('api_error') }}</div>
                @endif
                <div class="panel-top"><span>Portrait hologram</span><strong>€350</strong></div>
                <div class="panel-rule"></div>
                <ul class="included-list">
                    <li><span>01</span> Personal photo review by our laboratory</li>
                    <li><span>02</span> Handcrafted portrait hologram</li>
                    <li><span>03</span> Digital GIF preview after approval</li>
                </ul>
                <form action="{{ route('checkout.complete') }}" method="POST">
                    @csrf
                    <button class="button button-accent flow-button" type="submit">Confirm demo payment <span>€350&nbsp; →</span></button>
                </form>
                <p class="fine-print">By continuing, you reserve a place in our production queue. Payment processing and the production API will be connected here later.</p>
            </section>
            <aside class="flow-note"><span class="note-mark">✳</span>
                <p>Your portrait is already uploaded. After payment is confirmed, it will be marked ready for the production API.</p>
            </aside>
        </div>
    </main>
    <footer class="site-footer"><span>© {{ date('Y') }} Dutch Holographic Laboratory</span><a href="{{ url('/') }}">Back to the story ↗</a></footer>
</body>

</html>
