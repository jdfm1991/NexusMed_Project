<?php

namespace App\Filament\Resources\AuditEvents;

use App\Filament\Resources\AuditEvents\Pages\CreateAuditEvent;
use App\Filament\Resources\AuditEvents\Pages\EditAuditEvent;
use App\Filament\Resources\AuditEvents\Pages\ListAuditEvents;
use App\Filament\Resources\AuditEvents\Schemas\AuditEventForm;
use App\Filament\Resources\AuditEvents\Tables\AuditEventsTable;
use App\Models\Reporting\AuditEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AuditEventResource extends Resource
{
    protected static ?string $model = AuditEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ShieldCheck;
    protected static string|UnitEnum|null $navigationGroup = 'Reportes y Auditoría';
    protected static ?string $navigationLabel = 'Auditoría';
    protected static ?string $modelLabel = 'Evento de Auditoría';
    protected static ?string $pluralModelLabel = 'Eventos de Auditoría';

    public static function form(Schema $schema): Schema
    {
        return AuditEventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AuditEventsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false; // Los eventos son inmutables, no se crean manualmente
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditEvents::route('/'),
        ];
    }
}
