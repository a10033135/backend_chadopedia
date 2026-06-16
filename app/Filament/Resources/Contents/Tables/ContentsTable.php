<?php

namespace App\Filament\Resources\Contents\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ContentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('title')
                    ->label('名稱')
                    ->searchable(),
                TextColumn::make('categories.title')
                    ->label('分類')
                    ->badge()
                    ->separator(','),
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('reading_kana')
                    ->label('讀音（假名）')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reading_romaji')
                    ->label('讀音（羅馬字）')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('meta_title')
                    ->label('SEO 標題')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('meta_description')
                    ->label('SEO 描述')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('狀態')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'draft' => '草稿',
                        'published' => '已發布',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'published' => 'success',
                        'draft' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('published_at')
                    ->label('發布時間')
                    ->dateTime()
                    ->sortable(),
                IconColumn::make('is_indexable')
                    ->label('可索引')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('canonical_url')
                    ->label('Canonical URL')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('has_image')
                    ->label('有圖片')
                    ->boolean(),
                IconColumn::make('is_enabled')
                    ->label('啟用')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('狀態')
                    ->options([
                        'draft' => '草稿',
                        'published' => '已發布',
                    ]),
                SelectFilter::make('categories')
                    ->label('分類')
                    ->relationship('categories', 'title')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_enabled')
                    ->label('啟用狀態'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
