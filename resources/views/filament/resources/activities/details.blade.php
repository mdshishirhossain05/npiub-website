{{-- Field-by-field before and after. Long body text is not recorded, so this
     shows what changed rather than a full copy of the record. --}}
<div style="display:flex;flex-direction:column;gap:1rem">
    <dl style="display:grid;grid-template-columns:auto 1fr;gap:0.35rem 1rem;font-size:0.8rem">
        <dt class="text-gray-500 dark:text-gray-400">When</dt>
        <dd class="text-gray-950 dark:text-white">{{ $activity->created_at?->format('j F Y, g:i a') }}</dd>

        <dt class="text-gray-500 dark:text-gray-400">Who</dt>
        <dd class="text-gray-950 dark:text-white">
            {{ $activity->causer?->name ?? 'System' }}
            @if ($activity->causer?->email)
                <span class="text-gray-500 dark:text-gray-400">({{ $activity->causer->email }})</span>
            @endif
        </dd>
    </dl>

    @if ($activity->description === 'updated' && filled($changes))
        <div style="overflow-x:auto">
            <table style="width:100%;border-collapse:collapse;font-size:0.8rem">
                <thead>
                    <tr class="text-gray-500 dark:text-gray-400">
                        <th style="text-align:left;padding:0.4rem 0.6rem;font-weight:500">Field</th>
                        <th style="text-align:left;padding:0.4rem 0.6rem;font-weight:500">Before</th>
                        <th style="text-align:left;padding:0.4rem 0.6rem;font-weight:500">After</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($changes as $change)
                        <tr style="border-top:1px solid rgba(0,0,0,0.06)">
                            <td class="text-gray-950 dark:text-white" style="padding:0.45rem 0.6rem;font-weight:600;white-space:nowrap">{{ $change['field'] }}</td>
                            <td class="text-gray-500 dark:text-gray-400" style="padding:0.45rem 0.6rem">{{ $change['from'] }}</td>
                            <td class="text-gray-950 dark:text-white" style="padding:0.45rem 0.6rem">{{ $change['to'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif (filled($changes))
        <ul style="display:flex;flex-direction:column;gap:0.25rem;font-size:0.8rem">
            @foreach ($changes as $change)
                <li>
                    <strong class="text-gray-950 dark:text-white">{{ $change['field'] }}:</strong>
                    <span class="text-gray-600 dark:text-gray-300">{{ $change['to'] }}</span>
                </li>
            @endforeach
        </ul>
    @else
        <p class="text-gray-500 dark:text-gray-400" style="font-size:0.8rem">No field values were recorded for this entry.</p>
    @endif

    <p class="text-gray-500 dark:text-gray-400" style="font-size:0.72rem">
        Long text — a notice’s wording, a page’s content, a biography — is not stored here, so the site’s history stays small.
        Passwords are never recorded.
    </p>
</div>
