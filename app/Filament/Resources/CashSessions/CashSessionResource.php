<?php

namespace App\Filament\Resources\CashSessions;

use App\Filament\Resources\CashSessions\Pages\CreateCashSession;
use App\Filament\Resources\CashSessions\Pages\EditCashSession;
use App\Filament\Resources\CashSessions\Pages\ListCashSessions;
use App\Filament\Resources\CashSessions\Schemas\CashSessionForm;
use App\Filament\Resources\CashSessions\Tables\CashSessionsTable;
use App\Models\Finance\CashSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CashSessionResource extends Resource
{
    protected static ?string $model = CashSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Calculator;
    protected static string|UnitEnum|null $navigationGroup = 'Finanzas';
    protected static ?string $navigationLabel = 'Sesiones de Caja';
    protected static ?string $modelLabel = 'Sesión de Caja';
    protected static ?string $pluralModelLabel = 'Sesiones de Caja';

    public static function form(Schema $schema): Schema
    {
        return CashSessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CashSessionsTable::configure($table);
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
            'index' => ListCashSessions::route('/'),
            'create' => CreateCashSession::route('/create'),
            'edit' => EditCashSession::route('/{record}/edit'),
        ];
    }
}
