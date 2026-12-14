<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($this->getTenants() as $tenant)
            <div class="border rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-800">
                <h3 class="text-lg font-semibold">{{ $tenant->name }}</h3>
                <p class="text-sm text-gray-500">RIF: {{ $tenant->rif }}</p>
                <x-filament::button
                    wire:click="selectTenant('{{ $tenant->id }}')"
                    class="mt-3"
                >
                    Seleccionar
                </x-filament::button>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>