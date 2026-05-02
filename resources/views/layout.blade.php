<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CharityHub - Nonprofit Donation Platform')</title>
    <meta name="description" content="@yield('description', 'Support nonprofits and make a real impact with CharityHub')">
    <meta property="og:title" content="@yield('og_title', 'CharityHub')">
    <meta property="og:description" content="@yield('og_description', 'Support nonprofits and make a real impact')">
    <meta property="og:image" content="@yield('og_image', asset('images/og-image.png'))">
    <meta property="og:url" content="@yield('og_url', url()->current())">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}"></script>
    @stack('styles')
</head>

<body class="bg-gray-50">
    @include('public.components.navigation')

    <main>
        @yield('content')
    </main>

    @include('public.components.footer')

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    @stack('scripts')
</body>

</html>