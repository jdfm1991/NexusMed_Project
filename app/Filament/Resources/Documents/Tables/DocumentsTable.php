<?php

namespace App\Filament\Resources\Documents\Tables;

use App\Actions\Billing\IssueInvoiceAction;
use App\Actions\Billing\IssueNoteAction;
use App\Actions\Billing\VoidInvoiceAction;
use App\Models\Billing\Document;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('document_type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'invoice' => 'Factura',
                        'credit_note' => 'Nota de Crédito',
                        'debit_note' => 'Nota de Débito',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'invoice' => 'primary',
                        'credit_note' => 'warning',
                        'debit_note' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('number')
                    ->label('Número')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('control_number')
                    ->label('N° Control')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('client.name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('VES')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'draft' => 'Borrador',
                        'ready' => 'Listo',
                        'sent' => 'Enviado',
                        'issued' => 'Emitido',
                        'voided' => 'Anulado',
                        'contingency' => 'Contingencia',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'draft' => 'gray',
                        'ready' => 'info',
                        'sent' => 'warning',
                        'issued' => 'success',
                        'voided' => 'danger',
                        'contingency' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('issue_date')
                    ->label('Fecha Emisión')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('document_type')
                    ->label('Tipo')
                    ->options([
                        'invoice' => 'Factura',
                        'credit_note' => 'Nota de Crédito',
                        'debit_note' => 'Nota de Débito',
                    ]),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'draft' => 'Borrador',
                        'ready' => 'Listo',
                        'sent' => 'Enviado',
                        'issued' => 'Emitido',
                        'voided' => 'Anulado',
                        'contingency' => 'Contingencia',
                    ]),
            ])
            ->actions([
                EditAction::make()
                    ->visible(fn(Document $record): bool => in_array($record->status, ['draft', 'ready'])),
                Action::make('issue')
                    ->label('Emitir')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn(Document $record): bool => in_array($record->status, ['draft', 'ready']))
                    ->requiresConfirmation()
                    ->action(function (Document $record): void {
                        try {
                            if ($record->document_type === 'invoice') {
                                app(IssueInvoiceAction::class)->execute($record);
                            } else {
                                app(IssueNoteAction::class)->execute($record);
                            }

                            Notification::make()
                                ->title('Documento emitido')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al emitir')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('void')
                    ->label('Anular')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn(Document $record): bool => $record->document_type === 'invoice' && $record->status === 'issued')
                    ->requiresConfirmation()
                    ->form([
                        Textarea::make('reason')
                            ->label('Motivo de Anulación')
                            ->required(),
                    ])
                    ->action(function (Document $record, array $data): void {
                        try {
                            app(VoidInvoiceAction::class)->execute($record, $data['reason'], true);

                            Notification::make()
                                ->title('Factura anulada')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al anular')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
