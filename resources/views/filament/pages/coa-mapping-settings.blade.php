<x-filament-panels::page>
    <x-filament-panels::form wire:submit="save">
        {{ $this->form }}

        <div class="mt-4">
            <x-filament::button type="submit">
                Simpan Mapping
            </x-filament::button>
        </div>
    </x-filament-panels::form>
</x-filament-panels::page>
