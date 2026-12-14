@php
    $tenant = app(\App\Tenancy\TenantContext::class)->get();
@endphp

@if ($tenant)
    <div class="flex items-center gap-2 px-3 py-1 text-sm bg-gray-100 dark:bg-gray-800 rounded-lg">
        <span class="font-medium">{{ $tenant->name }}</span>
        <a href="{{ \App\Filament\Pages\SelectTenant::getUrl() }}" class="text-primary-600 hover:underline">
            Cambiar
        </a>
    </div>
@endif