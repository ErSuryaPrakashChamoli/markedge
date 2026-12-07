<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        @can('seo.update')
            <div class="mt-6">
                <x-filament::button type="submit">Save robots.txt</x-filament::button>
            </div>
        @endcan
    </form>
</x-filament-panels::page>
