<x-mail::message>
# New order #{{ $order->id }}

{{ $order->name }} has paid for a portrait hologram.

<x-mail::table>
| | |
|:--|:--|
| **Customer** | {{ $order->name }} |
| **Email** | {{ $order->email }} |
| **Amount** | €{{ number_format($order->amount_in_cents / 100, 2, ',', '.') }} |
| **Paid with** | {{ $order->payment_method?->getLabel() ?? '—' }} |
| **Photos** | {{ count($order->photo_paths ?? []) }} |
| **Paid at** | {{ $order->paid_at?->format('d-m-Y H:i') ?? '—' }} |
</x-mail::table>

<x-mail::button :url="$adminUrl">
View order in the admin panel
</x-mail::button>

Reply to this email to contact the customer directly.
</x-mail::message>
