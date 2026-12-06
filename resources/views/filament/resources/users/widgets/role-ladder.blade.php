<div>
    <x-filament::section collapsible collapsed persist-collapsed collapse-id="role-ladder">
        <x-slot name="heading">Who can do what</x-slot>
        <x-slot name="description">The five levels, strongest first. Everyone may only appoint people below their own level.</x-slot>

        <ol style="display:flex;flex-direction:column;gap:0.75rem;counter-reset:tier">
            @foreach ($this->rows() as $row)
                <li style="display:flex;gap:0.75rem;align-items:flex-start;padding-bottom:0.75rem;border-bottom:1px solid rgba(0,0,0,0.06)">
                    <span aria-hidden="true"
                          class="text-gray-400 dark:text-gray-500"
                          style="flex:none;width:1.4rem;text-align:right;font-variant-numeric:tabular-nums;font-size:0.8rem;line-height:1.5">
                        {{ $loop->iteration }}
                    </span>

                    <div style="min-width:0">
                        <p style="display:flex;flex-wrap:wrap;align-items:center;gap:0.4rem">
                            <strong class="text-gray-950 dark:text-white">{{ $row['label'] }}</strong>

                            @if ($row['isMine'])
                                <x-filament::badge size="xs" color="primary">You</x-filament::badge>
                            @endif

                            @if ($row['canAppoint'])
                                <x-filament::badge size="xs" color="gray">You can appoint</x-filament::badge>
                            @endif
                        </p>

                        <p class="text-gray-600 dark:text-gray-300" style="font-size:0.82rem;margin-top:0.15rem">
                            {{ $row['description'] }}
                        </p>

                        <p class="text-gray-500 dark:text-gray-400" style="font-size:0.75rem;margin-top:0.2rem">
                            Can appoint: {{ $row['appoints'] }}
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>

        <p class="text-gray-500 dark:text-gray-400" style="font-size:0.75rem;margin-top:0.85rem">
            Nobody can change their own level, deactivate their own account, or delete themselves — and the owner cannot be deleted by anyone.
        </p>

        @if ($this->chiefCount() > 1)
            <p class="text-gray-500 dark:text-gray-400" style="font-size:0.75rem;margin-top:0.4rem">
                There are <strong class="text-gray-950 dark:text-white">{{ $this->chiefCount() }} chief administrators</strong> besides the owner.
                They cannot remove one another, so only the owner can take that level back.
            </p>
        @endif
    </x-filament::section>
</div>
