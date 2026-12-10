<x-mail::message>
# New contact request

{{ $contactMessage->name }} sent a message through the contact page.

<x-mail::table>
| | |
|:--|:--|
| **Name** | {{ $contactMessage->name }} |
| **Email** | {{ $contactMessage->email }} |
| **Phone** | {{ $contactMessage->phone ?: 'Not provided' }} |
</x-mail::table>

<x-mail::panel>
{{ $contactMessage->message }}
</x-mail::panel>

<x-mail::button :url="$adminUrl">
Open in the admin panel
</x-mail::button>

Reply to this email to answer {{ $contactMessage->name }} directly.
</x-mail::message>
