<?php

namespace App\Filament\Resources\RoleAssignments;

use App\Filament\Resources\RoleAssignments\Pages\CreateRoleAssignment;
use App\Filament\Resources\RoleAssignments\Pages\EditRoleAssignment;
use App\Filament\Resources\RoleAssignments\Pages\ListRoleAssignments;
use App\Filament\Resources\RoleAssignments\Schemas\RoleAssignmentForm;
use App\Filament\Resources\RoleAssignments\Tables\RoleAssignmentsTable;
use App\Models\Identity\RoleAssignment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RoleAssignmentResource extends Resource
{
    protected static ?string $model = RoleAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserGroup;
    protected static string|UnitEnum|null $navigationGroup = 'Configuracion y Seguridad';
    protected static ?string $navigationLabel = 'Asignación de Roles';
    protected static ?string $modelLabel = 'Asignación';
    protected static ?string $pluralModelLabel = 'Asignaciones';

    public static function form(Schema $schema): Schema
    {
        return RoleAssignmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RoleAssignmentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoleAssignments::route('/'),
            'create' => CreateRoleAssignment::route('/create'),
            'edit' => EditRoleAssignment::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();

        // Super-admin y Gerente Corporativo ven todas las asignaciones
        if ($user && ($user->is_super_admin || $user->hasRole('Gerente Corporativo'))) {
            return $query->withoutGlobalScope(\App\Scopes\TenantScope::class);
        }

        return $query;
    }
}
