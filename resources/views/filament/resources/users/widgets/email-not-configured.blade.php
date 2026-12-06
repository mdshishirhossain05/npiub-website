<div>
    <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning">
        <x-slot name="heading">This site cannot send email yet</x-slot>

        <p class="text-gray-600 dark:text-gray-300" style="font-size:0.85rem">
            New members of staff will <strong class="text-gray-950 dark:text-white">not</strong> receive their invitation,
            and “Forgot password” will not work. Their accounts still work — use
            <strong class="text-gray-950 dark:text-white">Copy sign-in link</strong> on their row and pass the link on yourself.
        </p>

        <p class="text-gray-500 dark:text-gray-400" style="font-size:0.78rem;margin-top:0.5rem">
            To fix it, create a mailbox with your hosting provider (for example <code>no-reply@npiub.edu.bd</code>)
            and put its details in the site’s <code>.env</code> file under <code>MAIL_</code>. Whoever set up this site can do it in a few minutes.
        </p>
    </x-filament::section>
</div>
