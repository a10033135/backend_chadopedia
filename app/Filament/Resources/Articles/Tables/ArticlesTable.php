<?php

namespace App\Filament\Resources\Articles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('標題')
                    ->searchable(),
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('kind')
                    ->label('類型')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'pillar' => '支柱頁',
                        'lesson' => '課程內容',
                        default => $state,
                    }),
                TextColumn::make('visibility')
                    ->label('閱讀權限')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'public' => '公開',
                        'subscriber' => '訂閱者',
                        default => $state,
                    }),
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
                TextColumn::make('author')
                    ->label('作者')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reading_time')
                    ->label('閱讀時間')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('meta_title')
                    ->label('SEO 標題')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('meta_description')
                    ->label('SEO 描述')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_indexable')
                    ->label('可索引')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('canonical_url')
                    ->label('Canonical URL')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('published_at')
                    ->label('發布時間')
                    ->dateTime()
                    ->sortable(),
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
                SelectFilter::make('kind')
                    ->label('類型')
                    ->options([
                        'pillar' => '支柱頁',
                        'lesson' => '課程內容',
                    ]),
                SelectFilter::make('status')
                    ->label('狀態')
                    ->options([
                        'draft' => '草稿',
                        'published' => '已發布',
                    ]),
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
