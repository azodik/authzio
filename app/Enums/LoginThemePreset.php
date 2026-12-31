<?php

namespace App\Enums;

enum LoginThemePreset: string
{
    case Azodik = 'azodik';
    case Midnight = 'midnight';
    case Ocean = 'ocean';
    case Forest = 'forest';
    case Sunset = 'sunset';
    case Rose = 'rose';
    case Mono = 'mono';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $preset): string => $preset->value, self::cases());
    }

    public function cssClass(): string
    {
        return 'theme-preset-'.$this->value;
    }
}
