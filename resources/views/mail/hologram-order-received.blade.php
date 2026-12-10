<x-mail::message>
# Hologram paid

{{ $hologramOrder->name }} paid for a physical hologram (hologram order #{{ $hologramOrder->id }}).

<x-mail::table>
| | |
|:--|:--|
| **Size** | {{ $hologramOrder->size_name }} |
| **Price** | €{{ number_format($hologramOrder->price_in_cents / 100, 2, ',', '.') }} |
| **Paid with** | {{ $hologramOrder->payment_method?->getLabel() ?? '—' }} |
| **Customer** | {{ $hologramOrder->name }} |
| **Email** | {{ $hologramOrder->email }} |
| **Phone** | {{ $hologramOrder->phone }} |
| **Address** | {{ $hologramOrder->full_address }} |
| **Portrait order** | #{{ $hologramOrder->order_id ?? '—' }} |
</x-mail::table>

<x-mail::button :url="$adminUrl">
View hologram order in the admin panel
</x-mail::button>

Reply to this email to contact the customer directly.
</x-mail::message>
