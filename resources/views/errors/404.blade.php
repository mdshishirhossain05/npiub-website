{{--
    A 404 happens while the site is perfectly healthy — someone followed an old
    link or mistyped an address. So it wears the site's own masthead and footer
    rather than the bare standalone page, which looked like a different website
    and left the visitor with one way out.

    500 and 503 deliberately keep the standalone layout: those mean something is
    broken, and rendering the full chrome would ask the database for menus and
    settings at exactly the moment that may be what failed.
--}}
<x-layouts.app
    title="Page not found — NPI University of Bangladesh"
    description="The page you are looking for may have moved or no longer exists. Search the site or start from the sections below.">

    <section class="wrap-read py-24 text-center">
        <span class="glabel">Error 404</span>

        <h1 class="mt-4 font-serif text-[clamp(2rem,4vw,2.75rem)]" style="color:var(--ink)">
            We cannot find that page
        </h1>

        <p class="mx-auto mt-4 max-w-xl text-[1.02rem] leading-relaxed" style="color:var(--ink-soft)">
            The address may have changed, or the page may no longer exist. Searching usually
            finds it faster than guessing the address.
        </p>

        <div class="mx-auto mt-10 max-w-xl">
            <livewire:site-search />
        </div>

        <div class="mt-12 border-t pt-10" style="border-color:var(--line)">
            <h2 class="glabel">Or start from</h2>
            <ul class="mt-5 flex flex-wrap items-center justify-center gap-x-8 gap-y-3">
                @foreach ([
                    ['Home', url('/')],
                    ['Admissions', url('/admissions')],
                    ['Academics', url('/academics')],
                    ['Notices', url('/notices')],
                    ['Faculty', url('/faculty')],
                    ['Contact', url('/contact')],
                ] as [$label, $href])
                    <li><a class="more" href="{{ $href }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
    </section>
</x-layouts.app>
