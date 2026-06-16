<?php

namespace App\Filament\Resources\Contents\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ContentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('名稱')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('說明')
                    ->columnSpanFull(),
                Select::make('categories')
                    ->label('所屬分類')
                    ->relationship('categories', 'title')
                    ->multiple()
                    ->searchable()
                    ->preload(),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(160)
                    ->helperText('用於網址，建議使用羅馬拼音'),
                TextInput::make('reading_kana')
                    ->label('讀音（假名）')
                    ->maxLength(100),
                TextInput::make('reading_romaji')
                    ->label('讀音（羅馬字）')
                    ->maxLength(160),
                TextInput::make('meta_title')
                    ->label('SEO 標題')
                    ->maxLength(160),
                TextInput::make('meta_description')
                    ->label('SEO 描述')
                    ->maxLength(255),
                Select::make('status')
                    ->label('狀態')
                    ->options([
                        'draft' => '草稿',
                        'published' => '已發布',
                    ])
                    ->required()
                    ->default('published')
                    ->native(false),
                DateTimePicker::make('published_at')
                    ->label('發布時間')
                    ->helperText('狀態設為「已發布」且留空時，會自動填入目前時間'),
                Toggle::make('is_indexable')
                    ->label('允許搜尋引擎索引')
                    ->default(true),
                TextInput::make('canonical_url')
                    ->label('Canonical URL')
                    ->url()
                    ->maxLength(255),
                Toggle::make('has_image')
                    ->label('有圖片'),
                Toggle::make('is_enabled')
                    ->label('啟用')
                    ->default(true),
            ]);
    }
}
