<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('parent_id')
                    ->label('上層分類')
                    ->relationship(
                        name: 'parent',
                        titleAttribute: 'title',
                        modifyQueryUsing: fn (Builder $query, ?Category $record) => $record
                            ? $query->whereKeyNot($record->getKey())
                            : $query,
                    )
                    ->searchable()
                    ->preload()
                    ->helperText('留空＝頂層分類'),
                TextInput::make('title')
                    ->label('名稱')
                    ->required()
                    ->maxLength(100),
                Textarea::make('description')
                    ->label('說明')
                    ->columnSpanFull(),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(160)
                    ->helperText('用於網址，建議使用羅馬拼音'),
                TextInput::make('meta_title')
                    ->label('SEO 標題')
                    ->maxLength(160),
                TextInput::make('meta_description')
                    ->label('SEO 描述')
                    ->maxLength(255),
                TextInput::make('sort_order')
                    ->label('排序')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('has_image')
                    ->label('有圖片'),
                Toggle::make('is_enabled')
                    ->label('啟用')
                    ->default(true),
            ]);
    }
}
