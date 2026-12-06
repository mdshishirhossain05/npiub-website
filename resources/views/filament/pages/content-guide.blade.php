<x-filament-panels::page>
    <p class="text-sm text-gray-500 dark:text-gray-400" style="margin-top:-0.5rem">
        Not sure where a page on the website is edited? Find it below and click <strong>Edit</strong> to jump straight to the right screen.
    </p>

    <x-filament::section>
        <x-slot name="heading">How this panel works</x-slot>
        <x-slot name="description">A few conventions used on every screen.</x-slot>

        <ul style="display:flex;flex-direction:column;gap:0.6rem">
            @foreach ($this->conventions() as $tip)
                <li style="display:flex;gap:0.6rem;align-items:flex-start">
                    <span style="flex:none;margin-top:0.4rem;width:5px;height:5px;border-radius:9999px;background:currentColor;opacity:0.35"></span>
                    <p class="text-gray-600 dark:text-gray-300" style="font-size:0.85rem">
                        <strong class="text-gray-950 dark:text-white">{{ $tip['title'] }}</strong> — {{ $tip['note'] }}
                    </p>
                </li>
            @endforeach
        </ul>
    </x-filament::section>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:1.25rem">
        @foreach ($this->guide() as $section)
            <x-filament::section>
                <x-slot name="heading">{{ $section['title'] }}</x-slot>

                <ul style="display:flex;flex-direction:column;gap:0.85rem">
                    @foreach ($section['items'] as $item)
                        <li style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding-bottom:0.85rem;border-bottom:1px solid rgba(0,0,0,0.06)">
                            <div style="min-width:0">
                                <p class="text-gray-950 dark:text-white" style="font-weight:600">{{ $item['page'] }}</p>
                                <p class="text-gray-500 dark:text-gray-400" style="font-size:0.8rem;margin-top:0.15rem">{{ $item['note'] }}</p>
                            </div>
                            <div style="display:flex;flex:none;align-items:center;gap:0.5rem">
                                @if (! empty($item['view']))
                                    <a href="{{ $item['view'] }}" target="_blank" rel="noopener"
                                       class="text-gray-500 dark:text-gray-400" style="font-size:0.75rem;text-decoration:underline">
                                        View
                                    </a>
                                @endif
                                <x-filament::button tag="a" :href="$item['admin']" size="xs" color="primary">
                                    Edit
                                </x-filament::button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
