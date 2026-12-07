@php
    // Error pages render without the Vue app (they must work even when the app cannot boot).
    $ms = request()->is('ms') || request()->is('ms/*');
    $home = $ms ? url('/ms') : url('/');
    $contact = $ms ? url('/ms/contact-us') : url('/contact-us');
@endphp
<!DOCTYPE html>
<html lang="{{ $ms ? 'ms' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $ms ? $titleMs : $title }} | Mega Inspire</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;
        background:#0B1628;color:#fff;font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;line-height:1.6}
        main{max-width:36rem;text-align:center}.code{font-size:.8rem;letter-spacing:.3em;color:#D5B66C;font-weight:700;text-transform:uppercase}
        h1{font-size:clamp(1.8rem,5vw,2.6rem);line-height:1.2;margin:.75rem 0 1rem}p{color:#c4cee0;margin:0 0 2rem}
        .brand{font-weight:800;letter-spacing:.18em;margin-bottom:2.5rem}.brand span{color:#D5B66C}
        a.btn{display:inline-block;margin:.35rem;padding:.8rem 1.6rem;border-radius:999px;font-weight:600;text-decoration:none}
        .primary{background:#D5B66C;color:#0B1628}.primary:hover{background:#e2c98f}.ghost{border:1px solid rgba(255,255,255,.3);color:#fff}
        .ghost:hover{border-color:#D5B66C;color:#e2c98f}a:focus-visible{outline:2px solid #D5B66C;outline-offset:3px}
    </style>
</head>
<body>
<main>
    <div class="brand">MEGA <span>INSPIRE</span></div>
    <div class="code">{{ $code }}</div>
    <h1>{{ $ms ? $titleMs : $title }}</h1>
    <p>{{ $ms ? $messageMs : $message }}</p>
    <a class="btn primary" href="{{ $home }}">{{ $ms ? 'Kembali ke Laman Utama' : 'Back to Home' }}</a>
    <a class="btn ghost" href="{{ $contact }}">{{ $ms ? 'Hubungi Kami' : 'Contact Us' }}</a>
</main>
</body>
</html>
