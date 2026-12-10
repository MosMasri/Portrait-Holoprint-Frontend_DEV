<x-layout title="Payment successful" description="Your payment was successful and your portrait hologram is being prepared.">
    <section class="flow-page">
        <div class="flow-intro">
            <p class="eyebrow">Step 03 / Your hologram</p>
            <h1>Payment<br><em>successful.</em></h1>
            <p>Thank you{{ $order ? ', '.$order->name : '' }}! Your production slot is reserved. Your hologram preview appears below as soon as it is ready.</p>
        </div>

        <div class="success-message" role="status">
            Payment received{{ $order?->payment_method ? ' with '.$order->payment_method->getLabel() : '' }}{{ $order ? ' · Order #'.$order->id : '' }}
        </div>

        <div class="checkout-layout result-layout">
            <section class="hologram-result" aria-label="Your hologram preview">
                <div class="hologram-frame">
                    <span class="upload-icon">✳</span>
                    <strong>Your hologram is being prepared</strong>
                    <span>The preview will appear here when it is ready.</span>
                </div>
            </section>
            <aside class="flow-note"><span class="note-mark">✳</span>
                <p>We will also email the preview to {{ $order?->email ?? 'you' }}. Questions? <a class="text-link" href="{{ route('contact') }}">Contact us</a>.</p>
            </aside>
        </div>
    </section>
</x-layout>
