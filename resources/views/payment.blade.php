@php
    $formattedAmount = '€'.number_format($amountInCents / 100, 2, ',', '.');
@endphp
<x-layout title="Pay for your {{ strtolower($itemName) }}" description="Choose how you want to pay for your {{ strtolower($itemName) }}.">
    <section class="flow-page payment-page">
        <a class="text-link back-link" href="{{ $backUrl }}"><span>←</span> {{ $backLabel }}</a>

        <div class="payment-card">
            <div class="payment-test-banner" role="note">Test mode · no money is charged</div>

            <div class="payment-summary">
                <div>
                    <p class="eyebrow">Dutch Holographic Laboratory</p>
                    <p class="payment-summary-item">{{ $itemName }}{{ $order ? ' · Order #'.$order->id : '' }}</p>
                </div>
                <strong class="payment-amount">{{ $formattedAmount }}</strong>
            </div>

            <form action="{{ $actionUrl }}" method="POST" class="payment-form">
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

                <button class="button button-accent flow-button" type="submit">Pay {{ $formattedAmount }} <span>→</span></button>
            </form>

            <p class="fine-print">This is a test payment. Every payment is approved automatically and no money is charged.</p>
        </div>
    </section>
</x-layout>
