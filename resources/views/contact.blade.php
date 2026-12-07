<x-layout title="Contact" description="Questions about your portrait hologram? Send the Dutch Holographic Laboratory a message.">
    <section class="flow-page upload-page">
        <div class="flow-intro">
            <p class="eyebrow">Contact</p>
            <h1>Ask us<br><em>anything.</em></h1>
            <p>Questions about your photos, your order or the hologram itself? Send us a message and our laboratory will get back to you.</p>
        </div>

        @if (session('contact_message_sent'))
        <div class="success-message" role="status">Thank you for your message. We will get back to you as soon as possible.</div>
        @endif

        <form class="upload-form contact-form" action="{{ route('contact.submit') }}" method="POST">
            @csrf
            @if ($errors->any())
            <div class="success-message" role="alert">
                @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif
            <div class="upload-fields">
                <label><span>Your name</span><input type="text" name="name" value="{{ old('name') }}" placeholder="Your name" maxlength="255" required></label>
                <label><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" maxlength="255" required></label>
                <label><span>Phone number (optional)</span><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+31 6 12345678" maxlength="30"></label>
                <label class="upload-fields-wide"><span>Your message</span><textarea name="message" rows="7" placeholder="How can we help you?" maxlength="5000" required>{{ old('message') }}</textarea></label>
            </div>
            <button class="button button-accent flow-button contact-button" type="submit">Send message <span>→</span></button>
            <p class="fine-print">We only use your details to answer your question.</p>
        </form>
    </section>
</x-layout>
