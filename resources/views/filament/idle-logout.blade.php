{{-- Signs out an unattended screen. The server enforces the same limit (LogOutWhenIdle). --}}
@auth
<div id="mi-idle" role="alert" hidden style="position:fixed;inset:auto 1rem 5.5rem 1rem;z-index:60;margin:auto;max-width:24rem;padding:.875rem 1rem;border-radius:.75rem;background:#000;color:#fff;border:2px solid #ff2b83;text-align:center">
    You will be signed out in under a minute. Tap anywhere to stay.
</div>
<script>
    (() => {
        const limit = {{ (int) config('inspireone.idle_minutes') * 60000 }};
        const every = {{ \App\Http\Middleware\LogOutWhenIdle::REPORT_EVERY * 1000 }};
        const key = 'inspireone-active';
        const notice = document.getElementById('mi-idle');
        let reported = Date.now();
        let leaving = false;

        const post = (url) => fetch(url, { method: 'POST', redirect: 'manual', headers: { 'X-CSRF-TOKEN': @js(csrf_token()) } });
        const goToLogin = () => window.location.assign(@js(filament()->getLoginUrl()));
        const idle = () => Date.now() - Number(localStorage.getItem(key));

        const leave = () => {
            if (leaving) return;
            leaving = true;
            post(@js(filament()->getLogoutUrl())).finally(goToLogin);
        };

        const check = () => {
            if (idle() >= limit) leave();
            else notice.hidden = idle() < limit - 60000;
        };

        const active = () => {
            if (leaving || idle() >= limit) return check();
            localStorage.setItem(key, Date.now());
            notice.hidden = true;
            if (Date.now() - reported < every) return;
            reported = Date.now();
            // A redirect means the server has already signed this session out.
            post(@js(route('staff.still-here'))).then((r) => (r.type === 'opaqueredirect' || r.status === 419) && goToLogin());
        };

        localStorage.setItem(key, Date.now()); // opening a page is activity, and tabs share it
        ['pointerdown', 'keydown', 'input', 'wheel', 'touchstart', 'scroll'].forEach((e) => addEventListener(e, active, { capture: true, passive: true }));
        // Phones pause timers while locked: look again as soon as the screen is back.
        document.addEventListener('visibilitychange', check);
        setInterval(check, 5000);
    })();
</script>
@endauth
