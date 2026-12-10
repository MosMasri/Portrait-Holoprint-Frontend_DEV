<x-layout title="Payment successful" description="Your payment was successful and your portrait hologram is being prepared.">
    <section class="flow-page">
        <div class="flow-intro">
            <p class="eyebrow">Step 03 / Your hologram</p>
            <h1>Payment<br><em>successful.</em></h1>
            <p>Thank you{{ $order ? ', '.$order->name : '' }}! Your production slot is reserved. Your hologram preview appears below as soon as it is ready.</p>
        </div>

        <div class="success-message" role="status">
            @if (session('hologram_ordered'))
            Payment received. Thank you for ordering your hologram! We will contact you to plan delivery.
            @else
            Payment received{{ $order?->payment_method ? ' with '.$order->payment_method->getLabel() : '' }}{{ $order ? ' · Order #'.$order->id : '' }}
            @endif
        </div>

        <div class="checkout-layout result-layout">
            <section class="hologram-result" aria-label="Your hologram preview">
                <div class="hologram-frame">
                    <span class="upload-icon">✳</span>
                    <strong>Your hologram is being prepared</strong>
                    <span>The preview will appear here when it is ready.</span>
                </div>

                @if ($order?->hologramOrder)
                <div class="hologram-ordered">
                    <span>Hologram ordered and paid</span>
                    <strong>{{ $order->hologramOrder->size_name }} · {{ $order->hologramOrder->formattedPrice() }}</strong>
                    <small>Delivery to {{ $order->hologramOrder->full_address }}</small>
                </div>

                <form action="{{ route('order.new') }}" method="POST">
                    @csrf
                    <button class="button button-accent flow-button hologram-order-button" type="submit">Start a new order <span>→</span></button>
                </form>
                @elseif ($order)
                <a class="button button-accent flow-button hologram-order-button" href="{{ route('hologram.create') }}">Order your hologram <span>→</span></a>
                @endif
            </section>
            <aside class="flow-note"><span class="note-mark">✳</span>
                <p>We will also email the preview to {{ $order?->email ?? 'you' }}. Questions? <a class="text-link" href="{{ route('contact') }}">Contact us</a>.</p>
                @unless ($order?->hologramOrder)
                <form action="{{ route('order.new') }}" method="POST" class="new-order-form">
                    @csrf
                    <button class="text-link new-order-link" type="submit">Start a new order <span>→</span></button>
                </form>
                @endunless
            </aside>
        </div>
    </section>
</x-layout>
