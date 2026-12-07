@props(['faqs'])

@forelse ($faqs as $faq)
<details>
    <summary>{{ $faq->question }}<span>+</span></summary>
    <p>{!! nl2br(e($faq->answer)) !!}</p>
</details>
@empty
<p class="faq-empty">Have a question? <a class="text-link" href="{{ route('contact') }}">Send us a message <span>→</span></a></p>
@endforelse
