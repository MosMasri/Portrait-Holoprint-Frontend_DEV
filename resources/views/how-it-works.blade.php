<x-layout title="How it works">
    <section class="intro-band" id="story">
        <p class="eyebrow">How it works</p>
        <h2>From your video<br><em>to a hologram.</em></h2>
        <p class="section-lead">We transform a simple portrait video into a physical holographic image. You send the material, our team checks whether it is suitable, and we take care of the holographic production.</p>
    </section>

    <section class="demonstration" id="demonstration">
        <div class="demo-image">
            <img src="{{ asset('images/AphroditeAngle.jpg') }}" alt="Holographic portrait face scan" loading="lazy">
        </div>
        <div class="demo-copy">
            <p class="eyebrow">What happens after you start</p>
            <h2>Three steps.<br><em>One portrait.</em></h2>
            <p>First you reserve your production slot. Then you upload a short portrait video. After our team approves it, we create your hologram and send you a GIF preview.</p>
            <a class="text-link" href="{{ route('process') }}">See the process <span>↗</span></a>
        </div>
    </section>

    <x-purchase />
</x-layout>
