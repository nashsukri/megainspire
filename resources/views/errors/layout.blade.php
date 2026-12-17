@php
    // Error pages render without the Vue app (they must work even when the app cannot boot).
    $ms = request()->is('ms') || request()->is('ms/*');
    $home = $ms ? url('/ms') : url('/');
    $contact = $ms ? url('/ms/contact-us') : url('/contact-us');

    // Technical reason for server errors, shown ONLY to a signed-in Super Admin (visitors never see it),
    // so problems on hosting without log access can be diagnosed from the browser.
    $diagnostic = null;
    if (($code ?? null) === '500' && isset($exception)) {
        try {
            $viewer = auth()->user();
            if ($viewer && method_exists($viewer, 'isSuperAdmin') && $viewer->isSuperAdmin()) {
                $cause = $exception->getPrevious() ?? $exception;
                $diagnostic = class_basename($cause).': '.\Illuminate\Support\Str::limit($cause->getMessage(), 600)
                    ."\n".\Illuminate\Support\Str::after($cause->getFile(), base_path().DIRECTORY_SEPARATOR).':'.$cause->getLine();
            }
        } catch (\Throwable) {
            $diagnostic = null;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $ms ? 'ms' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $ms ? $titleMs : $title }} | Mega Inspire</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('fonts/montserrat/montserrat.css') }}">
    <style>
        /* Brand Identity Guideline v1.0: Primary Black, Mega Pink #FF2B83 (pink-600 #E0006F behind white text). */
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;
        background:#000;color:#fff;font-family:Montserrat,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;line-height:1.6;
        position:relative;overflow:hidden}
        body::after{content:"";position:fixed;right:0;bottom:0;width:min(26rem,60vw);height:min(14rem,30vh);background:#FF2B83;
        clip-path:polygon(100% 35%,100% 100%,40% 100%);z-index:-1}
        main{max-width:36rem;text-align:center}.code{font-size:.8rem;letter-spacing:.3em;color:#FF2B83;font-weight:700;text-transform:uppercase}
        h1{font-size:clamp(1.8rem,5vw,2.6rem);line-height:1.2;margin:.75rem 0 1rem;font-weight:800}p{color:#c8c8ce;margin:0 0 2rem}
        .brand{display:block;height:3.5rem;width:auto;margin:0 auto 2.5rem}
        a.btn{display:inline-block;margin:.35rem;padding:.8rem 1.6rem;border-radius:999px;font-weight:600;text-decoration:none}
        .primary{background:#E0006F;color:#fff}.primary:hover{background:#C8005F}.ghost{border:1px solid rgba(255,255,255,.3);color:#fff}
        .ghost:hover{border-color:#FF2B83;color:#FF7FB3}a:focus-visible{outline:2px solid #FF2B83;outline-offset:3px}
        .diag{margin:2rem 0 0;padding:1rem 1.1rem;border:1px dashed #FF2B83;border-radius:.75rem;text-align:left;font:.8rem/1.5 ui-monospace,Menlo,monospace;color:#fff;white-space:pre-wrap;word-break:break-word}
        .diag b{display:block;font-family:Montserrat,sans-serif;color:#FF7FB3;margin-bottom:.35rem}
    </style>
</head>
<body>
<main>
    <img class="brand" src="{{ asset('images/brand/logo-horizontal-reverse.svg') }}" alt="Mega Inspire">
    <div class="code">{{ $code }}</div>
    <h1>{{ $ms ? $titleMs : $title }}</h1>
    <p>{{ $ms ? $messageMs : $message }}</p>
    <a class="btn primary" href="{{ $home }}">{{ $ms ? 'Kembali ke Laman Utama' : 'Back to Home' }}</a>
    <a class="btn ghost" href="{{ $contact }}">{{ $ms ? 'Hubungi Kami' : 'Contact Us' }}</a>
    @if ($diagnostic)
        <div class="diag"><b>Super Admin only — technical reason (send this to your developer):</b>{{ $diagnostic }}</div>
    @endif
</main>
</body>
</html>
