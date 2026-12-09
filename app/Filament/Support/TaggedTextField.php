<?php

namespace App\Filament\Support;

use App\Cms\TaggedText;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * A heading or subheading whose HTML element the admin chooses (App\Cms\TaggedText): the text field,
 * a tag dropdown beside it, and an "Edit HTML" button that opens both as one element, so the tag can
 * be changed and inline formatting written by hand.
 */
class TaggedTextField
{
    /**
     * @param  string|Closure(): mixed  $defaultTag  The tag used while the dropdown is empty.
     */
    public static function heading(Field $text, string $tagName, string $tagPlaceholder = 'H2 (default)', string|Closure $defaultTag = TaggedText::DEFAULT_HEADING_TAG): Grid
    {
        return static::make($text, $tagName, 'Heading tag', TaggedText::HEADING_TAGS, $defaultTag, $tagPlaceholder);
    }

    /**
     * @param  string|Closure(): mixed  $defaultTag  The tag used while the dropdown is empty.
     */
    public static function subheading(Field $text, string $tagName, string $tagPlaceholder = 'Paragraph (default)', string|Closure $defaultTag = TaggedText::DEFAULT_SUBHEADING_TAG): Grid
    {
        return static::make($text, $tagName, 'Subheading tag', TaggedText::SUBHEADING_TAGS, $defaultTag, $tagPlaceholder);
    }

    /**
     * @param  array<string, string>  $tags
     * @param  string|Closure(): mixed  $defaultTag
     */
    public static function make(Field $text, string $tagName, string $tagLabel, array $tags, string|Closure $defaultTag, string $tagPlaceholder): Grid
    {
        $fallbackTag = array_key_first($tags);

        return Grid::make(['default' => 1, 'md' => 4])
            ->columnSpanFull()
            ->schema([
                $text->columnSpan(['default' => 1, 'md' => 3])
                    ->afterLabel([static::editHtmlAction($tagName, $tags, fn (): string => TaggedText::tag(value($defaultTag), $tags, $fallbackTag))]),
                Select::make($tagName)
                    ->label($tagLabel)
                    ->options($tags)
                    ->in(array_keys($tags))
                    ->placeholder($tagPlaceholder)
                    ->native(false),
            ]);
    }

    /**
     * Opens the text inside its element, e.g. <h2>Heading</h2>, and puts the edited tag and text back.
     * The dropdown only changes when the tag in the HTML differs from the one shown.
     *
     * @param  array<string, string>  $tags
     * @param  Closure(): string  $defaultTag
     */
    public static function editHtmlAction(string $tagName, array $tags, Closure $defaultTag): Action
    {
        $shownTag = fn (Get $get): string => TaggedText::tag($get($tagName), $tags, $defaultTag());

        return Action::make('editHtml')
            ->label('Edit HTML')
            ->icon(Heroicon::OutlinedCodeBracket)
            ->link()
            ->modalHeading('Edit HTML')
            ->modalDescription('Change the tag to '.implode(', ', array_map(fn (string $tag): string => "<{$tag}>", array_keys($tags))).', or add bold, italics, links and line breaks inside it. Other tags, classes, inline styles and scripts are removed.')
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitActionLabel('Apply HTML')
            ->fillForm(fn (Field $component, Get $get): array => ['html' => TaggedText::toHtml($component->getState(), $shownTag($get))])
            ->schema([
                CodeEditor::make('html')
                    ->hiddenLabel()
                    ->language(Language::Html)
                    ->wrap(),
            ])
            ->action(function (array $data, Field $component, Get $get, Set $set) use ($tagName, $tags, $shownTag): void {
                $currentTag = $shownTag($get);
                $parsed = TaggedText::fromHtml($data['html'] ?? null, $tags, $currentTag);

                $component->state($parsed['text']);

                if ($parsed['tag'] !== $currentTag) {
                    $set($tagName, $parsed['tag']);
                }
            });
    }
}
