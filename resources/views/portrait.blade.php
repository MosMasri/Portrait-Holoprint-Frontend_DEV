<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portrait Hologram | Dutch Holographic Laboratory</title>
    <meta name="description" content="Send us your portrait photos and we turn them into a unique hologram. Upload your photos, pay, and receive a GIF after approval.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body>
    @include('components.header')

    <main>
        <section class="hero" aria-labelledby="hero-title">
            <div class="hero-copy reveal">
                <p class="eyebrow">Your portrait · Reimagined as light</p>
                <h1 id="hero-title">Portrait<br><em>Hologram</em></h1>
                <p class="hero-intro">Send us your portrait photos and we turn your image into a one-of-a-kind hologram. A physical portrait you can keep forever.</p>
                <div class="hero-actions">
                    <a class="button button-light" href="{{ route('checkout') }}">Create your hologram <span>€350</span></a>
                    <a class="text-link" href="#demonstration">Check how it works <span>↓</span></a>
                </div>
            </div>
            <div class="hero-image reveal reveal-delay">
                <img src="{{ asset('images/portrait-young-woman-with-make-up.png') }}" alt="Portrait of a person ready to become a hologram" fetchpriority="high">
                <span class="image-caption">One portrait · A completely new dimension</span>
            </div>
        </section>

        <section class="intro-band" id="story">
            <p class="eyebrow">How it works</p>
            <h2>From your photo<br><em>to a hologram.</em></h2>
            <p class="section-lead">We transform simple portrait photos into a physical holographic image. You send the material, our team checks whether it is suitable, and we take care of the holographic production.</p>
        </section>

        <section class="demonstration" id="demonstration">
            <div class="demo-image">
                <img src="{{ asset('images/hologram-face-scan.jpg') }}" alt="Holographic portrait face scan" loading="lazy">
            </div>
            <div class="demo-copy">
                <p class="eyebrow">What happens after you start</p>
                <h2>Three steps.<br><em>One portrait.</em></h2>
                <p>First you reserve your production slot. Then you upload up to three portrait photos. After our team approves them, we create your hologram and send you a GIF preview.</p>
                <a class="text-link" href="{{ route('checkout') }}">Start your portrait <span>↗</span></a>
            </div>
        </section>

        <section class="facts" id="details">
            <div class="facts-heading">
                <p class="eyebrow">The process</p>
                <h2>Simple to send.<br><em>Impossible to forget.</em></h2>
            </div>
            <div class="fact-grid">
                <article><strong>01</strong>
                    <h3>Reserve your slot</h3>
                    <p>Pay €350 to start the process. For now, this is a demo payment and no real transaction is processed.</p>
                </article>
                <article><strong>02</strong>
                    <h3>Upload your photos</h3>
                    <p>Send up to three JPG, PNG or WEBP portrait photos. We review them for quality and suitability before production begins.</p>
                </article>
                <article><strong>03</strong>
                    <h3>Receive your GIF</h3>
                    <p>Once your photos are approved and processed, we send you a GIF preview of your finished holographic portrait.</p>
                </article>
            </div>
        </section>

        <section class="purchase">
            <div>
                <p class="eyebrow">Start your portrait</p>
                <h2>Make it<br><em>personal.</em></h2>
            </div>
            <div class="purchase-detail">
                <p>Send us your portrait photos and our laboratory turns them into a one-of-a-kind hologram. Upload up to three photos, then reserve your production slot.</p><a class="button button-accent" href="{{ route('checkout') }}">Start your portrait <span>€350&nbsp; ↗</span></a>
            </div>
        </section>

        <section class="faq" id="faq">
            <p class="eyebrow">Frequently asked questions</p>
            <h2>Questions &amp;<br><em>answers.</em></h2>
            <details>
                <summary>What kind of photos should I send?<span>+</span></summary>
                <p>Choose up to three clear portrait photos in JPG, PNG or WEBP format. Good lighting, a sharp focus, and a simple background help us create the best result.</p>
            </details>
            <details>
                <summary>What happens after I pay?<span>+</span></summary>
                <p>You are sent directly to the upload page. There you can provide your photos, name, and email address so our team can review the submission.</p>
            </details>
            <details>
                <summary>When do I receive my GIF?<span>+</span></summary>
                <p>After our team approves your photos and the holographic conversion is complete, we send you a GIF preview. We will contact you if we need anything else.</p>
            </details>
        </section>
    </main>

    <footer class="site-footer"><span>© {{ date('Y') }} Dutch Holographic Laboratory</span><span>Portrait holograms · Eindhoven</span><a href="{{ route('checkout') }}">Start your portrait ↗</a></footer>
</body>

</html>