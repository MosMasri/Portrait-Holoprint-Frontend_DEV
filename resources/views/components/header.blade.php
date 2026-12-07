<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Dutch Holographic Laboratory home">
            <img src="{{ asset('images/dutch-holographic-laboratory-4.jpg') }}" alt="Dutch Holographic Laboratory" loading="eager">
        </a>

        <nav class="site-nav" id="site-nav" aria-label="Main navigation" data-site-nav>
            <a href="{{ route('how-it-works') }}" @if (request()->routeIs('how-it-works')) aria-current="page" @endif>How it works</a>
            <a href="{{ route('process') }}" @if (request()->routeIs('process')) aria-current="page" @endif>The process</a>
            <a href="{{ route('faq') }}" @if (request()->routeIs('faq')) aria-current="page" @endif>FAQ</a>
            <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
        </nav>

        <div class="header-actions">
            <a class="nav-order" href="{{ route('checkout') }}">Order <span>€350</span></a>
            <button class="nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="Open menu" data-nav-toggle>
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>
