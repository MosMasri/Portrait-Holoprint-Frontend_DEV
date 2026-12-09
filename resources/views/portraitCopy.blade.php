<x-layout>
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-copy reveal">
            <p class="eyebrow">Your portrait · Reimagined as light</p>
            <h1 id="hero-title">Portrait<br><em>Hologram</em></h1>
            <p class="hero-intro">Send us a short portrait video and we turn your image into a one-of-a-kind hologram. A physical portrait you can keep forever.</p>
            <div class="hero-actions">
                <a class="button button-light" href="{{ route('checkout') }}">Create your hologram <span>€350</span></a>
                <a class="text-link" href="{{ route('how-it-works') }}">Check how it works <span>→</span></a>
            </div>
        </div>
        <div class="hero-image reveal reveal-delay">
            <img src="{{ asset('images/AphroditeFront.jpg') }}" alt="Portrait of a person ready to become a hologram" fetchpriority="high">
            <span class="image-caption">One portrait · A completely new dimension</span>
        </div>
    </section>

    <x-purchase />
</x-layout>

