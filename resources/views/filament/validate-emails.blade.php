<x-filament-panels::page>
    {{-- a card around the component, as the other admin pages have --}}
    <x-filament::section>
        {{-- the component keeps its own state: Livewire must not morph it --}}
        <div wire:ignore>
            @include('emailsvalidator::index')
        </div>
    </x-filament::section>
</x-filament-panels::page>
