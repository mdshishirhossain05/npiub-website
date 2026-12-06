<div class="framed p-7" style="background:var(--surface)">
    <span class="glabel">Request information</span>
    <h2 class="mt-3 font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Tell us about yourself</h2>
    <p class="mt-1 text-sm" style="color:var(--muted)">Share a few details and our admissions team will be in touch.</p>

    @if ($sent)
        <div class="mt-6 border px-4 py-3 text-sm" style="border-radius:2px;border-color:var(--green);background:color-mix(in srgb, var(--green) 10%, transparent);color:var(--green)">
            Thank you — your inquiry has been received. Our admissions team will contact you shortly.
            <button type="button" wire:click="$set('sent', false)" class="mt-2 block font-semibold underline">Send another inquiry</button>
        </div>
    @else
        @php $inp = 'w-full border px-4 py-2.5 text-sm'; $ok = 'border-color:var(--line);border-radius:2px;background:var(--ground)'; $bad = 'border-color:var(--crimson);border-radius:2px;background:var(--ground)'; @endphp
        <form wire:submit="submit" class="mt-6 space-y-4">
            {{-- Honeypot --}}
            {{-- A trap for robots. aria-hidden as well as hidden, so a screen reader does not announce an unlabelled field nobody should fill. --}}
            <input type="text" wire:model="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium" style="color:var(--ink)">Full name <span style="color:var(--crimson)">*</span></label>
                <input id="name" type="text" autocomplete="name" wire:model.blur="name" class="{{ $inp }}" style="{{ $errors->has('name') ? $bad : $ok }}">
                @error('name')<p class="mt-1 text-sm" style="color:var(--crimson)">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium" style="color:var(--ink)">Email <span style="color:var(--crimson)">*</span></label>
                <input id="email" type="email" autocomplete="email" wire:model.blur="email" class="{{ $inp }}" style="{{ $errors->has('email') ? $bad : $ok }}">
                @error('email')<p class="mt-1 text-sm" style="color:var(--crimson)">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm font-medium" style="color:var(--ink)">Phone</label>
                <input id="phone" type="tel" autocomplete="tel" wire:model.blur="phone" class="{{ $inp }}" style="{{ $errors->has('phone') ? $bad : $ok }}">
                @error('phone')<p class="mt-1 text-sm" style="color:var(--crimson)">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="program_id" class="mb-1.5 block text-sm font-medium" style="color:var(--ink)">Programme of interest</label>
                <select id="program_id" wire:model.blur="program_id" class="{{ $inp }}" style="{{ $ok }}">
                    <option value="">— Select —</option>
                    @foreach ($programs as $program)
                        <option value="{{ $program->id }}">{{ $program->name }}</option>
                    @endforeach
                </select>
                @error('program_id')<p class="mt-1 text-sm" style="color:var(--crimson)">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="message" class="mb-1.5 block text-sm font-medium" style="color:var(--ink)">Message</label>
                <textarea id="message" rows="3" wire:model.blur="message" class="{{ $inp }}" style="{{ $errors->has('message') ? $bad : $ok }}"></textarea>
                @error('message')<p class="mt-1 text-sm" style="color:var(--crimson)">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="btn-primary w-full justify-center" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">Submit inquiry</span>
                <span wire:loading wire:target="submit">Sending…</span>
            </button>
        </form>
    @endif
</div>
