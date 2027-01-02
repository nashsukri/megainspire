{{-- Lets phones add InspireONE to the home screen and open it like an app. --}}
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<link rel="manifest" href="{{ asset('inspireone.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('images/brand/inspireone-icon-180.png') }}">
<meta name="apple-mobile-web-app-title" content="InspireONE">
<meta name="theme-color" content="#000000">
<link rel="stylesheet" href="{{ asset('css/inspireone.css') }}?v={{ substr(md5_file(public_path('css/inspireone.css')), 0, 10) }}">
