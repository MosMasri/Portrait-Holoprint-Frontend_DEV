<x-layout title="Order your hologram" description="Choose the size of your hologram and where we should deliver it.">
    <section class="flow-page">
        <a class="text-link back-link" href="{{ route('checkout.success') }}"><span>←</span> Back</a>

        <div class="flow-intro">
            <p class="eyebrow">Step 04 / Order your hologram</p>
            <h1>Bring it<br><em>home.</em></h1>
            <p>Choose a size and tell us where to deliver your hologram. You pay in the next step.</p>
        </div>

        <form class="upload-form hologram-form" action="{{ route('hologram.store') }}" method="POST">
            @csrf

            @if ($errors->any())
            <div class="success-message hologram-errors" role="alert">
                @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif

            <fieldset class="hologram-sizes">
                <legend>Choose a size</legend>

                @foreach ($hologramSizes as $hologramSize)
                <label class="hologram-size">
                    <input type="radio" name="hologram_size_id" value="{{ $hologramSize->id }}" @checked((string) old('hologram_size_id', $details['hologram_size_id'] ?? '') === (string) $hologramSize->id) required>
                    <span class="hologram-size-preview" style="width: {{ min(90, $hologramSize->width_cm * 2) }}px; height: {{ min(90, $hologramSize->height_cm * 2) }}px" aria-hidden="true"></span>
                    <strong>{{ $hologramSize->name }}</strong>
                    <span class="hologram-size-price">{{ $hologramSize->formattedPrice() }}</span>
                </label>
                @endforeach
            </fieldset>

            <div class="upload-fields">
                <label><span>Phone number</span><input type="tel" name="phone" value="{{ old('phone', $details['phone']) }}" placeholder="+31 6 12345678" autocomplete="tel" required></label>
                <label><span>Street and house number</span><input type="text" name="address_line" value="{{ old('address_line', $details['address_line']) }}" placeholder="Hoofdstraat 1" autocomplete="street-address" required></label>
                <label><span>Postal code</span><input type="text" name="postal_code" value="{{ old('postal_code', $details['postal_code']) }}" placeholder="1234 AB" autocomplete="postal-code" required></label>
                <label><span>City</span><input type="text" name="city" value="{{ old('city', $details['city']) }}" placeholder="Amsterdam" autocomplete="address-level2" required></label>
            </div>

            <button class="button button-accent flow-button contact-button" type="submit">Continue to payment <span>→</span></button>
            <p class="fine-print">Name: {{ $order->name }} · Email: {{ $order->email }} · Order #{{ $order->id }}</p>
        </form>
    </section>
</x-layout>
