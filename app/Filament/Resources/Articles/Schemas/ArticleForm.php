<?php

namespace App\Filament\Resources\Articles\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('標題')
                    ->required()
                    ->maxLength(150),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(180)
                    ->helperText('用於網址，建議使用羅馬拼音'),
                Textarea::make('excerpt')
                    ->label('摘要')
                    ->columnSpanFull(),
                RichEditor::make('body')
                    ->label('內文')
                    ->columnSpanFull(),
                Select::make('kind')
                    ->label('類型')
                    ->options([
                        'pillar' => '支柱頁',
                        'lesson' => '課程內容',
                    ])
                    ->required()
                    ->default('pillar')
                    ->native(false),
                Select::make('visibility')
                    ->label('閱讀權限')
                    ->options([
                        'public' => '公開',
                        'subscriber' => '訂閱者',
                    ])
                    ->required()
                    ->default('public')
                    ->native(false),
                Select::make('status')
                    ->label('狀態')
                    ->options([
                        'draft' => '草稿',
                        'published' => '已發布',
                    ])
                    ->required()
                    ->default('draft')
                    ->native(false),
                DateTimePicker::make('published_at')
                    ->label('發布時間')
                    ->helperText('狀態設為「已發布」且留空時，會自動填入目前時間'),
                TextInput::make('author')
                    ->label('作者')
                    ->maxLength(100),
                TextInput::make('reading_time')
                    ->label('閱讀時間（分鐘）')
                    ->numeric(),
                TextInput::make('meta_title')
                    ->label('SEO 標題')
                    ->maxLength(160),
                TextInput::make('meta_description')
                    ->label('SEO 描述')
                    ->maxLength(255),
                Toggle::make('is_indexable')
                    ->label('允許搜尋引擎索引')
                    ->default(true),
                TextInput::make('canonical_url')
                    ->label('Canonical URL')
                    ->url()
                    ->maxLength(255),
            ]);
    }
}
