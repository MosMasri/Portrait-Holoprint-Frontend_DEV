<x-layout title="Pay for your portrait hologram" description="Choose how you want to pay for your portrait hologram.">
    <section class="flow-page payment-page">
        <a class="text-link back-link" href="{{ route('checkout') }}"><span>←</span> Back to your order</a>

        <div class="payment-card">
            <div class="payment-test-banner" role="note">Test mode · no money is charged</div>

            <div class="payment-summary">
                <div>
                    <p class="eyebrow">Dutch Holographic Laboratory</p>
                    <p class="payment-summary-item">Portrait hologram{{ $order ? ' · Order #'.$order->id : '' }}</p>
                </div>
                <strong class="payment-amount">€350,00</strong>
            </div>

            <form action="{{ route('checkout.complete') }}" method="POST" class="payment-form">
                @csrf
                <fieldset>
                    <legend>Choose a payment method</legend>

                    @error('payment_method')
                    <div class="success-message payment-error" role="alert">{{ $message }}</div>
                    @enderror

                    @foreach ($paymentMethods as $paymentMethod)
                    <label class="payment-method">
                        <input type="radio" name="payment_method" value="{{ $paymentMethod->value }}" @checked(old('payment_method', $loop->first ? $paymentMethod->value : null) === $paymentMethod->value) required>
                        <span class="payment-method-text">
                            <strong>{{ $paymentMethod->getLabel() }}</strong>
                            <small>{{ $paymentMethod->getDescription() }}</small>
                        </span>
                    </label>
                    @endforeach
                </fieldset>

                <button class="button button-accent flow-button" type="submit">Pay €350 <span>→</span></button>
            </form>

            <p class="fine-print">This is a test payment. Every payment is approved automatically and no money is charged.</p>
        </div>
    </section>
</x-layout>
