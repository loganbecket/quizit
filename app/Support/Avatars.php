<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/**
 * The parts of a user's avatar and the choices for each part. The avatar is drawn in the
 * browser with DiceBear's Avataaars style, and most keys are the names that Avataaars uses.
 * Quizit is for kids, so the lists leave out beards and the sad or gross faces.
 *
 * A user who has not made an avatar yet gets one picked from their user ID, so it stays the
 * same until they change it.
 */
final class Avatars
{
    private const HAIR_COLORS = [
        '#2c1b18' => 'Black',
        '#4a312c' => 'Dark brown',
        '#724133' => 'Brown',
        '#a55728' => 'Auburn',
        '#b58143' => 'Light brown',
        '#c93305' => 'Red',
        '#d6b370' => 'Blonde',
        '#ecdcbf' => 'Platinum',
        '#e8e1e1' => 'Gray',
        '#f59797' => 'Pastel pink',
        '#ff4fa3' => 'Hot pink',
        '#8b5cf6' => 'Purple',
        '#3b82f6' => 'Blue',
        '#22c55e' => 'Green',
    ];

    private const SKIN_COLORS = [
        '#ffdbb4' => 'Light',
        '#edb98a' => 'Light tan',
        '#d08b5b' => 'Tan',
        '#ae5d29' => 'Brown',
        '#614335' => 'Dark brown',
        '#f8d25c' => 'Yellow',
        '#fd9841' => 'Orange',
        '#9ee07a' => 'Alien green',
        '#8ecbff' => 'Sky blue',
    ];

    /** Colors for clothes, hats, and glasses. */
    private const COLORS = [
        '#262e33' => 'Black',
        '#3c4f5c' => 'Charcoal',
        '#929598' => 'Gray',
        '#e6e6e6' => 'Light gray',
        '#ffffff' => 'White',
        '#25557c' => 'Navy',
        '#5199e4' => 'Blue',
        '#65c9ff' => 'Sky blue',
        '#b1e2ff' => 'Light blue',
        '#a7ffc4' => 'Mint',
        '#22c55e' => 'Green',
        '#ffffb1' => 'Lemon',
        '#ff9f1c' => 'Orange',
        '#ff5c5c' => 'Red',
        '#ff488e' => 'Pink',
        '#ffafb9' => 'Light pink',
        '#8b5cf6' => 'Purple',
    ];

    private const BACKGROUNDS = [
        '#b1e2ff' => 'Light blue',
        '#d1d4f9' => 'Periwinkle',
        '#c0aede' => 'Lavender',
        '#ffd5dc' => 'Pink',
        '#ffdfbf' => 'Peach',
        '#fff3b0' => 'Lemon',
        '#c7f9cc' => 'Mint',
        '#e6e6e6' => 'Gray',
        '#ffffff' => 'White',
        '#65c9ff' => 'Sky blue',
        '#ff8fab' => 'Bubble gum',
        '#ffd166' => 'Sunshine',
    ];

    /**
     * Every part and its choices, as key => name.
     *
     * @var array<string, array<string, string>>
     */
    private const PARTS = [
        'hair' => [
            'shortFlat' => 'Short',
            'shortRound' => 'Short and round',
            'shortWaved' => 'Short and wavy',
            'shortCurly' => 'Short and curly',
            'theCaesar' => 'Buzz cut',
            'theCaesarAndSidePart' => 'Side part',
            'frizzle' => 'Quiff',
            'shavedSides' => 'Swoop',
            'shaggy' => 'Shaggy',
            'shaggyMullet' => 'Mullet',
            'sides' => 'Bald on top',
            'bob' => 'Bob',
            'bun' => 'Bun',
            'curly' => 'Curly',
            'curvy' => 'Wavy',
            'bigHair' => 'Big hair',
            'fro' => 'Afro',
            'froBand' => 'Afro with a headband',
            'dreads' => 'Long locs',
            'dreads01' => 'Short locs',
            'dreads02' => 'Twists',
            'frida' => 'Flowers',
            'longButNotTooLong' => 'Shoulder length',
            'miaWallace' => 'Bangs',
            'straight01' => 'Long and straight',
            'straight02' => 'Straight',
            'straightAndStrand' => 'Straight with a strand',
        ],
        'hairColor' => self::HAIR_COLORS,
        'skin' => self::SKIN_COLORS,
        'eyes' => [
            'default' => 'Open',
            'happy' => 'Happy',
            'hearts' => 'Hearts',
            'wink' => 'Wink',
            'winkWacky' => 'Silly wink',
            'surprised' => 'Surprised',
            'side' => 'Side look',
            'squint' => 'Squint',
            'closed' => 'Closed',
        ],
        'eyebrows' => [
            'default' => 'Classic',
            'defaultNatural' => 'Natural',
            'flatNatural' => 'Flat',
            'raisedExcited' => 'Excited',
            'raisedExcitedNatural' => 'Very excited',
            'upDown' => 'Curious',
            'upDownNatural' => 'Thinking',
        ],
        'mouth' => [
            'smile' => 'Big smile',
            'twinkle' => 'Grin',
            'default' => 'Smile',
            'tongue' => 'Tongue out',
            'eating' => 'Yum',
            'disbelief' => 'Oh!',
            'serious' => 'Serious',
        ],
        'glasses' => [
            'none' => 'No glasses',
            'round' => 'Round',
            'prescription01' => 'Classic',
            'prescription02' => 'Square',
            'kurt' => 'Big',
            'wayfarers' => 'Cool shades',
            'sunglasses' => 'Sunglasses',
            'eyepatch' => 'Pirate patch',
        ],
        'glassesColor' => self::COLORS,
        'hat' => [
            'none' => 'No hat',
            'crown' => 'Crown',
            'partyHat' => 'Party hat',
            'catEars' => 'Cat ears',
            'bunnyEars' => 'Bunny ears',
            'unicornHorn' => 'Unicorn horn',
            'halo' => 'Halo',
            'propellerCap' => 'Propeller cap',
            'winterHat04' => 'Cat beanie',
            'winterHat03' => 'Beanie',
            'winterHat02' => 'Pom-pom hat',
            'winterHat1' => 'Snow hat',
            'hat' => 'Sun hat',
            'hijab' => 'Hijab',
            'turban' => 'Turban',
        ],
        'hatColor' => self::COLORS,
        'clothes' => [
            'hoodie' => 'Hoodie',
            'shirtCrewNeck' => 'T-shirt',
            'shirtScoopNeck' => 'Scoop neck',
            'shirtVNeck' => 'V-neck',
            'graphicShirt' => 'Picture shirt',
            'overall' => 'Overalls',
            'collarAndSweater' => 'Sweater',
            'blazerAndShirt' => 'Blazer',
            'blazerAndSweater' => 'Blazer and sweater',
        ],
        'clothesColor' => self::COLORS,
        'shirtPicture' => [
            'pizza' => 'Pizza',
            'bear' => 'Bear',
            'deer' => 'Deer',
            'bat' => 'Bat',
            'diamond' => 'Diamond',
            'hola' => 'Hola',
        ],
        'decorations' => [
            'cheeks' => 'Rosy cheeks',
            'freckles' => 'Freckles',
            'sparkles' => 'Sparkles',
            'hearts' => 'Hearts',
            'stars' => 'Stars',
            'rainbow' => 'Rainbow',
        ],
        'background' => self::BACKGROUNDS,
    ];

    /**
     * The choices that a new avatar picks from. Parts that are not listed here pick from
     * all of their choices.
     *
     * @var array<string, list<string>>
     */
    private const STARTERS = [
        'hairColor' => ['#2c1b18', '#4a312c', '#724133', '#a55728', '#b58143', '#c93305', '#d6b370'],
        'skin' => ['#ffdbb4', '#edb98a', '#d08b5b', '#ae5d29', '#614335'],
        'eyes' => ['default', 'happy'],
        'eyebrows' => ['default', 'defaultNatural'],
        'mouth' => ['smile', 'twinkle', 'default'],
        'glasses' => ['none'],
        'hat' => ['none'],
        'clothes' => ['hoodie', 'shirtCrewNeck', 'shirtScoopNeck', 'shirtVNeck', 'graphicShirt', 'overall', 'collarAndSweater'],
    ];

    /**
     * Every part and its choices, for the avatar maker.
     *
     * @return array<string, list<array{key: string, name: string}>>
     */
    public static function options(): array
    {
        return array_map(
            fn (array $choices): array => array_map(
                fn (string $key, string $name): array => ['key' => $key, 'name' => $name],
                array_keys($choices),
                $choices,
            ),
            self::PARTS,
        );
    }

    /**
     * Validation rules for a whole avatar.
     *
     * @return array<string, array<mixed>>
     */
    public static function rules(): array
    {
        $rules = [];

        foreach (self::PARTS as $part => $choices) {
            $rules[$part] = ['required', 'string', Rule::in(array_keys($choices))];
        }

        $rules['decorations'] = ['present', 'array'];
        $rules['decorations.*'] = ['string', 'distinct', Rule::in(array_keys(self::PARTS['decorations']))];

        return $rules;
    }

    /**
     * A full avatar: the saved choices, with a picked choice for any part that is missing
     * or no longer offered.
     *
     * @param  array<string, mixed>|null  $saved
     * @return array<string, string|list<string>>
     */
    public static function complete(int $userId, ?array $saved): array
    {
        $avatar = [];

        foreach (self::PARTS as $part => $choices) {
            $value = $saved[$part] ?? null;

            if ($part === 'decorations') {
                $avatar[$part] = is_array($value)
                    ? array_values(array_unique(array_filter($value, fn (mixed $key): bool => is_string($key) && isset($choices[$key]))))
                    : [];

                continue;
            }

            $avatar[$part] = is_string($value) && isset($choices[$value])
                ? $value
                : self::pick($userId, $part, self::STARTERS[$part] ?? array_keys($choices));
        }

        return $avatar;
    }

    /**
     * Pick one choice from the user ID, so the same user always gets the same one.
     *
     * @param  list<string>  $choices
     */
    private static function pick(int $userId, string $part, array $choices): string
    {
        return $choices[crc32($userId.':'.$part) % count($choices)];
    }
}
