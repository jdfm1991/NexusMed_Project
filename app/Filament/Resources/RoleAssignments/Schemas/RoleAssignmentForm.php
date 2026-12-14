<?php

namespace App\Filament\Resources\RoleAssignments\Schemas;

use App\Models\Identity\Role;
use App\Models\Identity\Tenant;
use App\Models\Identity\User;
use Filament\Forms;
use Filament\Schemas\Schema;

class RoleAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('user_id')
                    ->label('Usuario')
                    ->options(User::pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Forms\Components\Select::make('role_id')
                    ->label('Rol')
                    ->options(Role::where('is_active', true)->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Forms\Components\Select::make('tenant_id')
                    ->label('Clínica')
                    ->options(Tenant::where('is_active', true)->pluck('name', 'id'))
                    ->searchable()
                    ->nullable(),
                Forms\Components\Select::make('scope')
                    ->label('Ámbito')
                    ->options([
                        'platform' => 'Plataforma',
                        'group' => 'Grupo',
                        'tenant' => 'Clínica',
                    ])
                    ->required()
                    ->default('tenant'),
                Forms\Components\DateTimePicker::make('assigned_at')
                    ->label('Asignado el')
                    ->default(now()),
            ]);
    }
}