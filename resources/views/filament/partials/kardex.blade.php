<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b">
                <th class="text-left p-2">Fecha</th>
                <th class="text-left p-2">Tipo</th>
                <th class="text-right p-2">Cantidad</th>
                <th class="text-right p-2">Costo Unit.</th>
                <th class="text-left p-2">Referencia</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr class="border-b">
                    <td class="p-2">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                    <td class="p-2">{{ $movement->movement_type }}</td>
                    <td class="p-2 text-right">{{ number_format($movement->quantity, 4) }}</td>
                    <td class="p-2 text-right">{{ $movement->unit_cost ? number_format($movement->unit_cost, 2) : '—' }}</td>
                    <td class="p-2">{{ $movement->reference ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-4 text-center text-gray-500">Sin movimientos registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>