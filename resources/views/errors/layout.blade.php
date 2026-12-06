{{--
    A deliberately standalone page: no components, no database, no compiled
    assets. 500 and 503 mean something is already broken, and rendering the
    site's real layout would ask for menus and settings at exactly the moment
    that may be what failed — turning an error page into a second error.

    404 and 403 happen while the site is healthy and use the real layout
    instead; see resources/views/errors/404.blade.php.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — NPI University of Bangladesh</title>
    {{--
        The colours are written out here because this page loads no stylesheet
        on purpose. They are the site's own values all the same, copied from
        :root in resources/css/app.css, and a test asserts they still match —
        a page nobody sees until something has gone wrong is exactly the page
        that drifts.

        It had drifted on every one of them. --ink was #0a0a0a where the site's
        is #14201a, a black warmed towards the green; --green was #0f8550 where
        the site's is #0d6b3c; and --muted was #64748b, which is Tailwind's
        slate-500 — a blue-grey, in a site whose greys all lean green. One
        default colour from a framework's palette is the whole tell.

        'Inter' led the font stack and could never arrive: @fontsource/inter is
        declared in package.json and imported nowhere, and this page would not
        load it even if it were. The stack is honest now.
    --}}
    <style>
        :root {
            --ground:#faf9f5; --ink:#16211c; --muted:#5f6a62;
            --green:#0b2b20; --action:#0f5a34; --action-hover:#0b4527;
        }
        /* The site offers a dark scheme, so an error in dark surroundings
           should not be a sheet of white. There is no saved-theme script here
           — that would need the localStorage read this page deliberately does
           without — so it follows the operating system alone. */
        @media (prefers-color-scheme: dark) {
            :root {
                --ground:#0b120e; --ink:#eef3ec; --muted:#8b998f;
                --green:#57b483; --action:#12784a; --action-hover:#0f6a40;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            color: var(--ink); background: var(--ground); padding:24px;
        }
        .wrap { max-width:520px; text-align:center; }
        .code { font-size:88px; font-weight:700; letter-spacing:-0.04em; line-height:1; color:var(--green); }
        h1 { font-size:24px; letter-spacing:-0.02em; margin:16px 0 8px; }
        p { color:var(--muted); line-height:1.6; margin:0 0 28px; }
        .btn {
            display:inline-block; background:var(--action); color:#fff; text-decoration:none;
            padding:12px 22px; border-radius:8px; font-weight:600; font-size:14px;
        }
        .btn:hover { background:var(--action-hover); }
        .btn:focus-visible { outline:2px solid var(--green); outline-offset:3px; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a class="btn" href="{{ url('/') }}">Back to homepage</a>
    </div>
</body>
</html>
