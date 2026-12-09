<?php

namespace App\Filament\Support;

use App\Cms\SectionLayout;
use App\Models\Page;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * The page layout editor: every section the host's template renders below the hero, moved
 * with the up/down arrows (or by dragging). Saved to `section_order`, completed by the model.
 */
class SectionOrderField
{
    public static function make(string $host): Section
    {
        $labels = SectionLayout::labels($host);

        return Section::make('Page layout')
            ->id("section-order-{$host}")
            ->description('Use the arrows to change the order sections appear on the page, below the hero. "Custom sections" is the list below, in its own order. Sections without content are skipped.')
            ->icon(Heroicon::OutlinedArrowsUpDown)
            ->schema([
                Repeater::make('section_order')
                    ->hiddenLabel()
                    ->simple(
                        Select::make('key')
                            ->options($labels)
                            ->disabled()
                            ->dehydrated()
                            ->native(false),
                    )
                    ->default(SectionLayout::defaultOrder($host))
                    ->addable(false)
                    ->deletable(false)
                    ->reorderableWithButtons(),
            ])
            ->collapsible()
            ->persistCollapsed()
            ->hidden(fn (?Model $record): bool => $record instanceof Page && $record->isHome())
            ->columnSpanFull();
    }
}
