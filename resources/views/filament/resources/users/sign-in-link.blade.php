{{-- Shown when email is not an option: the administrator reads the link and
     passes it on themselves. Regenerating it here invalidates any earlier
     link, which is stated plainly so nobody is surprised later.

     The link is plain selectable text, not a readonly input. Three reasons,
     all of them failures seen in practice:

     - navigator.clipboard exists only in a secure context, so over plain http
       it is undefined and a script cannot copy at all;
     - document.execCommand is removed or blocked in newer browsers;
     - a readonly input often cannot be selected on a phone, so even copying
       by hand fails there.

     user-select:all means one click — or one long press — selects the whole
     link, and the browser's own copy always works. The button is then a
     convenience rather than the only way through. --}}
<div x-data="{
        state: 'idle',
        select() {
            const node = this.$refs.link;
            const range = document.createRange();
            range.selectNodeContents(node);

            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);

            return node.textContent.trim();
        },
        async copy() {
            const text = this.select();

            try {
                if (window.isSecureContext && navigator.clipboard) {
                    await navigator.clipboard.writeText(text);
                    this.flash('copied');

                    return;
                }
            } catch (error) {
                // Blocked by permissions, or the document was not focused.
            }

            try {
                if (document.execCommand('copy')) {
                    this.flash('copied');

                    return;
                }
            } catch (error) {
                // Removed in some browsers; the link stays selected regardless.
            }

            this.state = 'manual';
        },
        flash(state) {
            this.state = state;
            setTimeout(() => { this.state = 'idle'; }, 2500);
        },
    }" style="display:flex;flex-direction:column;gap:0.85rem">
    <p class="text-gray-600 dark:text-gray-300" style="font-size:0.85rem">
        Give this link to <strong class="text-gray-950 dark:text-white">{{ $user->name }}</strong>. It lets them set their
        own password once, then stops working. It expires in 24 hours, and any link sent earlier has just been cancelled.
    </p>

    <div x-ref="link"
         @click="select()"
         class="text-gray-950 dark:text-white"
         style="user-select:all;-webkit-user-select:all;word-break:break-all;cursor:text;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:0.75rem;line-height:1.6;padding:0.65rem 0.75rem;border-radius:0.5rem;border:1px solid rgba(128,128,128,0.35);background:rgba(128,128,128,0.06)">{{ $link }}</div>

    <div style="display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap">
        <x-filament::button type="button" x-on:click="copy()" color="gray">
            <span x-show="state !== 'copied'">Copy link</span>
            <span x-show="state === 'copied'" x-cloak>Copied</span>
        </x-filament::button>

        <span class="text-gray-500 dark:text-gray-400" style="font-size:0.75rem">
            Or click the link above to select it, then press <strong>Ctrl</strong>+<strong>C</strong>.
        </span>
    </div>

    <p x-show="state === 'manual'" x-cloak class="text-warning-600 dark:text-warning-400" style="font-size:0.75rem">
        Your browser would not let the page copy for you — the link is selected, so press
        <strong>Ctrl</strong>+<strong>C</strong> (<strong>&#8984;</strong>+<strong>C</strong> on a Mac) now.
        On a phone, press and hold the link and choose Copy.
    </p>

    <p class="text-gray-500 dark:text-gray-400" style="font-size:0.75rem">
        Send it by a channel only they can read. Anyone holding this link can set the password on this account.
    </p>
</div>
