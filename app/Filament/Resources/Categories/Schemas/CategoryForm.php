<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Catalog\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Select::make('parent_id')
                    ->label('Categoría')
                    ->options(Category::pluck('name', 'id'))
                    ->searchable()
                    ->nullable(),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}
