<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Schemas;

use App\Domain\Blog\Models\Post;
use App\Filament\Support\ContentFormSchema as Shared;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Article')
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(200)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, callable $get, callable $set): void {
                            if (filled($state) && blank($get('slug'))) {
                                $set('slug', Str::slug($state));
                            }
                        }),

                    TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(200),

                    Select::make('post_category_id')
                        ->label('Category')
                        ->relationship('category', 'slug')
                        ->required()
                        ->helperText('Forms part of the URL: /blog/{category}/{slug}.'),

                    Select::make('author_id')->label('Author')->relationship('author', 'name'),

                    Textarea::make('excerpt')
                        ->rows(3)
                        ->maxLength(400)
                        ->helperText('Used on cards and as the fallback meta description.')
                        ->columnSpanFull(),

                    // Rich editor rather than raw HTML (§26). The toolbar is deliberately
                    // limited to what the article template actually styles — an editor
                    // offering fonts and colours produces pages that fight the design.
                    RichEditor::make('body')
                        ->toolbarButtons([
                            'h2', 'h3', 'bold', 'italic', 'link', 'bulletList', 'orderedList',
                            'blockquote', 'table', 'attachFiles', 'undo', 'redo',
                        ])
                        ->fileAttachmentsDirectory('blog/attachments')
                        ->helperText('Use Heading 2 and Heading 3 — they build the table of contents and the heading anchors automatically.')
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Image')
                ->schema([
                    FileUpload::make('featured_image')->image()->directory('blog')->imageEditor(),
                    TextInput::make('featured_image_alt')
                        ->label('Alt text')
                        ->maxLength(255)
                        ->helperText('Describe the image for screen readers and image search.'),
                ])
                ->columns(2),

            Section::make('Content cluster')
                ->description('Pillar pages anchor a topic; supporting articles link up to their pillar.')
                ->schema([
                    Toggle::make('is_pillar')->label('This is a pillar page'),
                    Select::make('pillar_id')
                        ->label('Belongs to pillar')
                        ->options(fn (): array => Post::query()
                            ->where('is_pillar', true)
                            ->pluck('slug', 'id')
                            ->all())
                        ->searchable()
                        ->helperText('Leave blank for standalone articles.'),
                ])
                ->columns(2)
                ->collapsed(),

            Section::make('FAQ')
                ->description('Rendered on the page and emitted as FAQPage structured data.')
                ->schema([
                    Repeater::make('faqs')
                        ->relationship()
                        ->schema([
                            TextInput::make('question')->required()->maxLength(300),
                            Textarea::make('answer')->required()->rows(3),
                        ])
                        ->orderColumn('position')
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['question'] ?? null),
                ])
                ->collapsed(),

            Section::make('Verification')
                ->schema([
                    TextInput::make('reviewed_by')->maxLength(120),
                    DatePicker::make('verified_at'),
                    DateTimePicker::make('content_updated_at')
                        ->label('Content last updated')
                        ->helperText('Shown to readers as "Updated on…" when later than the publish date.'),
                ])
                ->columns(2)
                ->collapsed(),

            Shared::publishing(),
            Shared::seo(),
        ]);
    }
}
