<?php

namespace App\Filament\Resources\PartyRoles;

use App\Filament\Resources\PartyRoles\Pages\CreatePartyRole;
use App\Filament\Resources\PartyRoles\Pages\EditPartyRole;
use App\Filament\Resources\PartyRoles\Pages\ListPartyRoles;
use App\Filament\Resources\PartyRoles\Schemas\PartyRoleForm;
use App\Filament\Resources\PartyRoles\Tables\PartyRolesTable;
use App\Models\Parties\PartyRole;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PartyRoleResource extends Resource
{
    protected static ?string $model = PartyRole::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Identification;
    protected static string|UnitEnum|null $navigationGroup = 'Directorio';
    protected static ?string $navigationLabel = 'Roles de Terceros';
    protected static ?string $modelLabel = 'Rol de Tercero';
    protected static ?string $pluralModelLabel = 'Roles de Terceros';

    public static function form(Schema $schema): Schema
    {
        return PartyRoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartyRolesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartyRoles::route('/'),
            'create' => CreatePartyRole::route('/create'),
            'edit' => EditPartyRole::route('/{record}/edit'),
        ];
    }
}
