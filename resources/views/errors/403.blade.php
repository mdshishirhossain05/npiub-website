{{-- Like the 404, this is reached while the site is healthy, so it keeps the
     site's own chrome. See the note in 404.blade.php for why 500 and 503 do not. --}}
<x-layouts.app
    title="Access denied — NPI University of Bangladesh"
    description="You do not have permission to view this page.">

    <section class="wrap-read py-24 text-center">
        <span class="glabel">Error 403</span>

        <h1 class="mt-4 font-serif text-[clamp(2rem,4vw,2.75rem)]" style="color:var(--ink)">
            You do not have access to this page
        </h1>

        <p class="mx-auto mt-4 max-w-xl text-[1.02rem] leading-relaxed" style="color:var(--ink-soft)">
            If you believe you should, sign in with an account that has permission, or ask
            the office that manages this section.
        </p>

        <div class="mt-10 flex flex-wrap items-center justify-center gap-x-8 gap-y-3">
            <a class="more" href="{{ url('/') }}">Home</a>
            <a class="more" href="{{ url('/contact') }}">Contact the university</a>
        </div>
    </section>
</x-layouts.app>
