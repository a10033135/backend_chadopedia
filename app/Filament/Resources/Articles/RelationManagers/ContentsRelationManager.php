<?php

namespace App\Filament\Resources\Articles\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContentsRelationManager extends RelationManager
{
    protected static string $relationship = 'contents';

    protected static ?string $title = '內容卡片';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->label('名稱'),
                TextColumn::make('slug')
                    ->label('Slug'),
                TextColumn::make('pivot.sort_order')
                    ->label('排序'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('pivot_sort_order')
            ->headerActions([
                AttachAction::make()
                    ->recordSelectSearchColumns(['title', 'slug']),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->toolbarActions([
                DetachBulkAction::make(),
            ]);
    }
}
