@props([
    'title' => 'Portrait Hologram',
    'description' => 'Send us a portrait video and we turn it into a unique hologram. Pay first, upload your video, and receive a GIF after approval.',
])

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | Dutch Holographic Laboratory</title>
    <meta name="description" content="{{ $description }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body>
    @include('components.header')

    <main>
        {{ $slot }}
    </main>

    <footer class="site-footer"><span>© {{ date('Y') }} Dutch Holographic Laboratory</span><span>Portrait holograms · Eindhoven</span><a href="{{ route('checkout') }}">Start your portrait ↗</a></footer>
</body>

</html>
