<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Whats MAI</title>
    <style>html,body{margin:0;background:#000}html{background:#000 url('/public/branding/mai-icon-192.png') center 46%/72px no-repeat}</style>
    @include('cloud.portal.mai_install_head')
</head>
<body class="mai-session" style="margin:0;background:#000;">
    @include('cloud.portal.mai_boot')
    @yield('content')
</body>
</html>
