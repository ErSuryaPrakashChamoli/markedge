<?php

namespace App\Models\Concerns;

use App\Cms\SectionLayout;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Hosts a typed block tree (Filament Builder format) in the `blocks` JSON column.
 * Block schemas and rendering live in App\Cms\Blocks (Phase 4/5).
 * The `section_order` column holds the editor-chosen order of the template's sections.
 */
trait HasBlocks
{
    public function initializeHasBlocks(): void
    {
        $this->mergeCasts(['blocks' => 'array']);
    }

    /**
     * @return array<int, array{type: string, data: array<string, mixed>}>
     */
    public function enabledBlocks(): array
    {
        return array_values(array_filter(
            is_array($this->blocks) ? $this->blocks : [],
            fn (mixed $block): bool => is_array($block) && ($block['data']['is_enabled'] ?? true) !== false,
        ));
    }

    /**
     * Always the complete section order for this record's template (see SectionLayout::resolve()).
     *
     * @return Attribute<array<int, string>, mixed>
     */
    protected function sectionOrder(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): array => SectionLayout::resolve($this->getMorphClass(), $value === null ? null : json_decode($value, true)),
            set: fn (mixed $value): ?string => SectionLayout::toStoredValue($this->getMorphClass(), $value),
        );
    }
}
