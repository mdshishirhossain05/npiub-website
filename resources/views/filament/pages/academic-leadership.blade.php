<x-filament-panels::page>
    <form wire:submit="save" class="fi-form space-y-6">
        {{ $this->form }}

        <div class="flex items-center gap-4">
            <x-filament::button type="submit" size="lg">
                Save changes
            </x-filament::button>

            <a href="{{ url('/faculty/deans') }}" target="_blank" rel="noopener"
               class="text-sm font-medium text-gray-500 underline underline-offset-4 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                View the page
            </a>
        </div>
    </form>
</x-filament-panels::page>
