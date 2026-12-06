<x-layouts.app :title="'Contact — '.config('app.name')" description="Address, phone numbers, email and office hours for NPI University of Bangladesh in Singair, Manikganj — and a form to send us a message.">
    <x-ui.page-hero section="contact" title="Contact Us" eyebrow="Get in Touch" :breadcrumbs="[['label' => 'Contact']]"
        intro="We'd love to hear from you. Reach out with any questions." />

    <section class="wrap page">
        <div class="grid gap-14 lg:grid-cols-12">
            {{-- Info --}}
            <div class="lg:col-span-5">
                <dl class="space-y-8">
                    <div id="location">
                        <dt class="glabel">Address</dt>
                        <dd class="mt-2 text-lg" style="color:var(--ink)">{{ \App\Models\SiteSetting::get('contact', 'address') }}</dd>
                    </div>
                    @php
                        $phone = \App\Models\SiteSetting::get('contact', 'phone');
                        $email = \App\Models\SiteSetting::get('contact', 'email');
                    @endphp
                    {{-- Tappable. A number somebody has to copy out by hand is
                         the contact page failing at the one thing it is for. --}}
                    <div>
                        <dt class="glabel">Phone</dt>
                        <dd class="mt-2 text-lg" style="color:var(--ink)">
                            @if (\App\Support\Dial::tel($phone))
                                <a href="{{ \App\Support\Dial::tel($phone) }}" class="hover:underline">{{ $phone }}</a>
                            @else
                                {{ $phone }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="glabel">Email</dt>
                        <dd class="mt-2 text-lg" style="color:var(--ink)">
                            @if (\App\Support\Dial::mailto($email))
                                <a href="{{ \App\Support\Dial::mailto($email) }}" class="hover:underline">{{ $email }}</a>
                            @else
                                {{ $email }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="glabel">Office Hours</dt>
                        <dd class="mt-2 text-lg" style="color:var(--ink)">{{ \App\Models\SiteSetting::get('contact', 'hours') }}</dd>
                    </div>
                </dl>
                @php
                    $socials = collect([
                        'Facebook' => \App\Models\SiteSetting::get('social', 'facebook'),
                        'YouTube' => \App\Models\SiteSetting::get('social', 'youtube'),
                        'LinkedIn' => \App\Models\SiteSetting::get('social', 'linkedin'),
                    ])->filter();
                @endphp
                @if ($socials->isNotEmpty())
                    <div class="mt-8 flex flex-wrap gap-4 text-sm">
                        @foreach ($socials as $label => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="font-medium" style="color:var(--green)">{{ $label }}</a>
                        @endforeach
                    </div>
                @endif
                @php $map = \App\Models\SiteSetting::get('contact', 'map_embed'); @endphp
                @if (filled($map))
                    <div class="framed mt-10 aspect-video w-full overflow-hidden">{!! $map !!}</div>
                @endif
            </div>

            {{-- Form --}}
            <div class="lg:col-span-6 lg:col-start-7">
                <span class="glabel">Enquiries</span>
                <h2 class="mt-3 font-serif text-2xl font-semibold tracking-tight" style="color:var(--ink)">Send a message</h2>

                @if (session('status'))
                    <x-ui.alert class="mt-5">{{ session('status') }}</x-ui.alert>
                @endif

                @php $inp = 'w-full border px-4 py-2.5 text-sm'; $inpStyle = 'border-color:var(--line);border-radius:2px;background:var(--ground)'; @endphp
                {{-- The form had no loading state at all, so on a slow
                     connection the same message could be sent three times
                     and arrive three times in the office's inbox. --}}
                <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-4"
                      x-data="{ sending: false }" @submit="sending = true">
                    @csrf
                    {{-- A trap for robots. aria-hidden as well as hidden, so a screen reader does not announce an unlabelled field nobody should fill. --}}
                    <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="Full name" name="name" :required="true">
                            <input id="name" name="name" autocomplete="name" value="{{ old('name') }}" required class="{{ $inp }}" style="{{ $inpStyle }}">
                        </x-ui.field>
                        <x-ui.field label="Email" name="email" :required="true">
                            <input id="email" type="email" name="email" autocomplete="email" value="{{ old('email') }}" required class="{{ $inp }}" style="{{ $inpStyle }}">
                        </x-ui.field>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="Phone" name="phone">
                            <input id="phone" type="tel" name="phone" autocomplete="tel" value="{{ old('phone') }}" class="{{ $inp }}" style="{{ $inpStyle }}">
                        </x-ui.field>
                        <x-ui.field label="Subject" name="subject">
                            <input id="subject" name="subject" value="{{ old('subject') }}" class="{{ $inp }}" style="{{ $inpStyle }}">
                        </x-ui.field>
                    </div>
                    <x-ui.field label="Message" name="message" :required="true">
                        <textarea id="message" name="message" rows="5" required class="{{ $inp }}" style="{{ $inpStyle }}">{{ old('message') }}</textarea>
                    </x-ui.field>
                    <button type="submit" class="btn-primary" :disabled="sending">
                        <span x-show="! sending">Send message</span>
                        <span x-show="sending" x-cloak>Sending…</span>
                    </button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.app>
