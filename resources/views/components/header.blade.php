<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Dutch Holographic Laboratory home">
            <img src="{{ asset('images/dutch-holographic-laboratory-4.jpg') }}" alt="Dutch Holographic Laboratory" loading="eager">
        </a>

        <nav class="site-nav" aria-label="Main navigation">
            <a href="{{ route('how-it-works') }}" @if (request()->routeIs('how-it-works')) aria-current="page" @endif>How it works</a>
            <a href="{{ route('process') }}" @if (request()->routeIs('process')) aria-current="page" @endif>The process</a>
            <a href="{{ route('faq') }}" @if (request()->routeIs('faq')) aria-current="page" @endif>FAQ</a>
            <a class="nav-order" href="{{ route('checkout') }}">Order <span>€350</span></a>
        </nav>
    </div>
</header>