<?php

namespace App\Support;

/**
 * The designs that a user can show behind the page, such as polka dots or stars. The style
 * sheet draws each one in the theme color. "None" leaves the background plain.
 */
final class BackgroundDesigns
{
    public const DEFAULT = 'none';

    private const DESIGNS = [
        'none' => 'None',
        'dots' => 'Polka dots',
        'stars' => 'Stars',
        'hearts' => 'Hearts',
        'waves' => 'Waves',
        'confetti' => 'Confetti',
        'bubbles' => 'Bubbles',
        'doodles' => 'Doodles',
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::DESIGNS);
    }

    /**
     * @return list<array{key: string, name: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (string $key, string $name): array => ['key' => $key, 'name' => $name],
            array_keys(self::DESIGNS),
            self::DESIGNS,
        );
    }
}
