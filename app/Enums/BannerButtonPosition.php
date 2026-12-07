<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Where an article's banner button sits inside the dark header banner.
 */
enum BannerButtonPosition: string implements HasLabel
{
    case TopLeft = 'top_left';
    case TopRight = 'top_right';
    case MiddleRight = 'middle_right';
    case BottomLeft = 'bottom_left';
    case BottomCenter = 'bottom_center';
    case BottomRight = 'bottom_right';

    public function getLabel(): string
    {
        return match ($this) {
            self::TopLeft => 'Top left (above the title)',
            self::TopRight => 'Top right (beside the breadcrumbs)',
            self::MiddleRight => 'Middle right (beside the title)',
            self::BottomLeft => 'Bottom left (under the author and date)',
            self::BottomCenter => 'Bottom center',
            self::BottomRight => 'Bottom right',
        };
    }

    public function isBottom(): bool
    {
        return in_array($this, [self::BottomLeft, self::BottomCenter, self::BottomRight], true);
    }
}
