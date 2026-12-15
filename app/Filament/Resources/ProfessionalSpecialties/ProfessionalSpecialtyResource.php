<?php

namespace App\Filament\Resources\ProfessionalSpecialties;

use App\Filament\Resources\ProfessionalSpecialties\Pages\CreateProfessionalSpecialty;
use App\Filament\Resources\ProfessionalSpecialties\Pages\EditProfessionalSpecialty;
use App\Filament\Resources\ProfessionalSpecialties\Pages\ListProfessionalSpecialties;
use App\Filament\Resources\ProfessionalSpecialties\Schemas\ProfessionalSpecialtyForm;
use App\Filament\Resources\ProfessionalSpecialties\Tables\ProfessionalSpecialtiesTable;
use App\Models\Parties\ProfessionalSpecialty;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProfessionalSpecialtyResource extends Resource
{
    protected static ?string $model = ProfessionalSpecialty::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AcademicCap;
    protected static string|UnitEnum|null $navigationGroup = 'Directorio';
    protected static ?string $navigationLabel = 'Especialidades de Profesionales';
    protected static ?string $modelLabel = 'Especialidad de Profesional';
    protected static ?string $pluralModelLabel = 'Especialidades de Profesionales';

    public static function form(Schema $schema): Schema
    {
        return ProfessionalSpecialtyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProfessionalSpecialtiesTable::configure($table);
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
            'index' => ListProfessionalSpecialties::route('/'),
            'create' => CreateProfessionalSpecialty::route('/create'),
            'edit' => EditProfessionalSpecialty::route('/{record}/edit'),
        ];
    }
}
