<?php

namespace App\Support;

/**
 * The color themes that a user can choose. Each theme comes from one accent color and a
 * background tint, and this class works out every color for both light and dark mode.
 *
 * The default theme, Classic, is the black and white look that the style sheet defines.
 */
class Themes
{
    public const DEFAULT = 'classic';

    /**
     * Accent colors as [lightness, chroma, hue] in OKLCH. The light shade keeps white text
     * readable on it, and the dark shade keeps near-black text readable on it.
     *
     * @var array<string, array{name: string, light: array{float, float, float}, dark: array{float, float, float}}>
     */
    private const SWATCHES = [
        'red' => ['name' => 'Red', 'light' => [0.577, 0.245, 27.325], 'dark' => [0.704, 0.191, 22.216]],
        'orange' => ['name' => 'Orange', 'light' => [0.553, 0.195, 38.402], 'dark' => [0.75, 0.183, 55.934]],
        'amber' => ['name' => 'Amber', 'light' => [0.555, 0.163, 48.998], 'dark' => [0.828, 0.189, 84.429]],
        'lime' => ['name' => 'Lime', 'light' => [0.532, 0.157, 131.589], 'dark' => [0.841, 0.238, 128.85]],
        'green' => ['name' => 'Green', 'light' => [0.527, 0.154, 150.069], 'dark' => [0.792, 0.209, 151.711]],
        'emerald' => ['name' => 'Emerald', 'light' => [0.508, 0.118, 165.612], 'dark' => [0.765, 0.177, 163.223]],
        'teal' => ['name' => 'Teal', 'light' => [0.511, 0.096, 186.391], 'dark' => [0.777, 0.152, 181.912]],
        'cyan' => ['name' => 'Cyan', 'light' => [0.52, 0.105, 223.128], 'dark' => [0.789, 0.154, 211.53]],
        'sky' => ['name' => 'Sky', 'light' => [0.5, 0.134, 242.749], 'dark' => [0.746, 0.16, 232.661]],
        'blue' => ['name' => 'Blue', 'light' => [0.546, 0.245, 262.881], 'dark' => [0.707, 0.165, 254.624]],
        'indigo' => ['name' => 'Indigo', 'light' => [0.511, 0.262, 276.966], 'dark' => [0.673, 0.182, 276.935]],
        'violet' => ['name' => 'Violet', 'light' => [0.541, 0.281, 293.009], 'dark' => [0.702, 0.183, 293.541]],
        'purple' => ['name' => 'Purple', 'light' => [0.558, 0.288, 302.321], 'dark' => [0.714, 0.203, 305.504]],
        'fuchsia' => ['name' => 'Fuchsia', 'light' => [0.518, 0.253, 323.949], 'dark' => [0.74, 0.238, 322.16]],
        'pink' => ['name' => 'Pink', 'light' => [0.525, 0.223, 3.958], 'dark' => [0.718, 0.202, 349.761]],
        'rose' => ['name' => 'Rose', 'light' => [0.514, 0.222, 16.935], 'dark' => [0.712, 0.194, 13.428]],
    ];

    /**
     * Named themes: an accent swatch, plus the hue and strength of the background tint.
     *
     * @var array<string, array{name: string, accent: string, tint_hue: float, tint: float}>
     */
    private const PRESETS = [
        'ocean' => ['name' => 'Ocean', 'accent' => 'blue', 'tint_hue' => 240.0, 'tint' => 1.0],
        'forest' => ['name' => 'Forest', 'accent' => 'emerald', 'tint_hue' => 150.0, 'tint' => 1.0],
        'sunset' => ['name' => 'Sunset', 'accent' => 'orange', 'tint_hue' => 25.0, 'tint' => 1.0],
        'lavender' => ['name' => 'Lavender', 'accent' => 'violet', 'tint_hue' => 300.0, 'tint' => 1.2],
        'berry' => ['name' => 'Berry', 'accent' => 'fuchsia', 'tint_hue' => 345.0, 'tint' => 1.0],
        'sand' => ['name' => 'Sand', 'accent' => 'amber', 'tint_hue' => 75.0, 'tint' => 1.2],
        'mint' => ['name' => 'Mint', 'accent' => 'teal', 'tint_hue' => 175.0, 'tint' => 1.0],
        'midnight' => ['name' => 'Midnight', 'accent' => 'indigo', 'tint_hue' => 270.0, 'tint' => 1.6],
    ];

    /**
     * The Classic colors, matching the defaults in the style sheet.
     *
     * @var array{light: array<string, string>, dark: array<string, string>}
     */
    private const CLASSIC = [
        'light' => [
            'background' => 'oklch(1 0 0)',
            'card' => 'oklch(1 0 0)',
            'primary' => 'oklch(0.205 0 0)',
            'accent' => 'oklch(0.97 0 0)',
            'border' => 'oklch(0.922 0 0)',
            'sidebar' => 'oklch(0.985 0 0)',
        ],
        'dark' => [
            'background' => 'oklch(0.145 0 0)',
            'card' => 'oklch(0.145 0 0)',
            'primary' => 'oklch(0.985 0 0)',
            'accent' => 'oklch(0.269 0 0)',
            'border' => 'oklch(0.269 0 0)',
            'sidebar' => 'oklch(0.205 0 0)',
        ],
    ];

    /**
     * Every theme key that a user can choose.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return [self::DEFAULT, ...array_keys(self::PRESETS), ...array_keys(self::SWATCHES)];
    }

    /**
     * The CSS custom properties for a theme, set on the page's root element. The style sheet
     * reads `--t-{token}` in light mode and `--t-{token}-dark` in dark mode. Classic sets none.
     *
     * @return array<string, string>
     */
    public static function variables(?string $key): array
    {
        $palette = self::palette($key);

        if ($palette === null) {
            return [];
        }

        $variables = [];

        foreach ($palette['light'] as $token => $color) {
            $variables["--t-{$token}"] = $color;
        }

        foreach ($palette['dark'] as $token => $color) {
            $variables["--t-{$token}-dark"] = $color;
        }

        return $variables;
    }

    /**
     * The themes for the appearance settings page, with a few colors from each for its preview.
     *
     * @return array{presets: list<array<string, mixed>>, swatches: list<array<string, mixed>>}
     */
    public static function options(): array
    {
        $preview = fn (array $palette): array => [
            'light' => array_intersect_key($palette['light'], self::CLASSIC['light']),
            'dark' => array_intersect_key($palette['dark'], self::CLASSIC['dark']),
        ];

        $presets = [['key' => self::DEFAULT, 'name' => 'Classic', ...self::CLASSIC]];

        foreach (self::PRESETS as $key => $preset) {
            $presets[] = ['key' => $key, 'name' => $preset['name'], ...$preview(self::palette($key) ?? self::CLASSIC)];
        }

        $swatches = [];

        foreach (self::SWATCHES as $key => $swatch) {
            $swatches[] = ['key' => $key, 'name' => $swatch['name'], ...$preview(self::palette($key) ?? self::CLASSIC)];
        }

        return ['presets' => $presets, 'swatches' => $swatches];
    }

    /**
     * Every themed color for light and dark mode, or null for Classic and unknown keys.
     *
     * @return array{light: array<string, string>, dark: array<string, string>}|null
     */
    private static function palette(?string $key): ?array
    {
        if ($key !== null && isset(self::PRESETS[$key])) {
            $preset = self::PRESETS[$key];

            return self::build(self::SWATCHES[$preset['accent']], $preset['tint_hue'], $preset['tint']);
        }

        if ($key !== null && isset(self::SWATCHES[$key])) {
            $swatch = self::SWATCHES[$key];

            return self::build($swatch, $swatch['light'][2], 1.0);
        }

        return null;
    }

    /**
     * Derive the colors from an accent swatch. Surfaces and borders take a faint tint, and
     * buttons, hover states, and the active sidebar item take the accent color.
     *
     * @param  array{light: array{float, float, float}, dark: array{float, float, float}}  $swatch
     * @return array{light: array<string, string>, dark: array<string, string>}
     */
    private static function build(array $swatch, float $tintHue, float $tint): array
    {
        [$l, $c, $h] = $swatch['light'];
        [$dl, $dc, $dh] = $swatch['dark'];

        $color = fn (float $lightness, float $chroma, float $hue): string => sprintf(
            'oklch(%s %s %s)',
            round($lightness, 3),
            round($chroma, 3),
            round($hue, 3),
        );
        $neutral = fn (float $lightness, float $chroma): string => $color($lightness, $chroma * $tint, $tintHue);

        $primary = $color($l, $c, $h);
        $ring = $color(0.75, min($c * 0.6, 0.15), $h);
        $darkPrimary = $color($dl, $dc, $dh);
        $darkOnPrimary = $color(0.2, 0.02, $dh);
        $darkRing = $color(0.55, min($dc * 0.6, 0.13), $dh);

        return [
            'light' => [
                'background' => $neutral(0.985, 0.006),
                'card' => 'oklch(1 0 0)',
                'popover' => 'oklch(1 0 0)',
                'primary' => $primary,
                'primary-foreground' => 'oklch(0.985 0 0)',
                'secondary' => $color(0.95, 0.03, $h),
                'secondary-foreground' => $color(0.38, 0.1, $h),
                'muted' => $neutral(0.965, 0.01),
                'accent' => $color(0.95, 0.03, $h),
                'accent-foreground' => $color(0.3, 0.07, $h),
                'border' => $neutral(0.915, 0.012),
                'input' => $neutral(0.915, 0.012),
                'ring' => $ring,
                'sidebar' => $neutral(0.97, 0.012),
                'sidebar-primary' => $primary,
                'sidebar-primary-foreground' => 'oklch(0.985 0 0)',
                'sidebar-accent' => $color(0.92, 0.045, $h),
                'sidebar-accent-foreground' => $color(0.3, 0.08, $h),
                'sidebar-border' => $neutral(0.91, 0.014),
                'sidebar-ring' => $ring,
            ],
            'dark' => [
                'background' => $neutral(0.16, 0.012),
                'card' => $neutral(0.195, 0.014),
                'popover' => $neutral(0.195, 0.014),
                'primary' => $darkPrimary,
                'primary-foreground' => $darkOnPrimary,
                'secondary' => $color(0.3, 0.045, $dh),
                'secondary-foreground' => $color(0.93, 0.03, $dh),
                'muted' => $neutral(0.26, 0.016),
                'accent' => $color(0.29, 0.04, $dh),
                'accent-foreground' => $color(0.96, 0.02, $dh),
                'border' => $neutral(0.29, 0.018),
                'input' => $neutral(0.29, 0.018),
                'ring' => $darkRing,
                'sidebar' => $neutral(0.2, 0.016),
                'sidebar-primary' => $darkPrimary,
                'sidebar-primary-foreground' => $darkOnPrimary,
                'sidebar-accent' => $color(0.31, 0.05, $dh),
                'sidebar-accent-foreground' => $color(0.96, 0.02, $dh),
                'sidebar-border' => $neutral(0.29, 0.018),
                'sidebar-ring' => $darkRing,
            ],
        ];
    }
}
