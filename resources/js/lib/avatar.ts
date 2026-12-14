import { Avatar, Style } from '@dicebear/core';
import definition from '@dicebear/styles/avataaars.json';
import type { AvatarChoices } from '@/types';

/**
 * Draws a user's avatar as one SVG picture. DiceBear's Avataaars style draws the person,
 * and this file adds the hats and decorations that Avataaars does not have, such as a
 * crown or a rainbow.
 *
 * The person is drawn a little smaller than the picture and at the bottom of it, so a tall
 * hat still fits above the hair.
 */
// The options come from the saved choices, which the server checks, so they stay plain strings.
const style = new Style<unknown>(definition);

const SIZE = 280;
const FIGURE_SCALE = 0.84;
const FIGURE_X = (SIZE - SIZE * FIGURE_SCALE) / 2;
const FIGURE_Y = SIZE - SIZE * FIGURE_SCALE;

/**
 * The part of the picture that each view shows, as an SVG view box. The head view centers
 * the face. The hat view leaves room above the head for a tall hat.
 */
const VIEWS = {
    full: `0 0 ${SIZE} ${SIZE}`,
    head: '45 33 190 190',
    hat: '40 0 200 200',
    face: '78 70 124 124',
} as const;

export type AvatarView = keyof typeof VIEWS;

/** Hats from Avataaars. They take the place of the hair. */
const STYLE_HATS = [
    'hat',
    'hijab',
    'turban',
    'winterHat1',
    'winterHat02',
    'winterHat03',
    'winterHat04',
];

/** Hats that use the hat color. */
const COLORED_HATS = [...STYLE_HATS, 'partyHat', 'propellerCap'];

/**
 * The highest point of each hairstyle, measured from the top of the Avataaars picture.
 * The hats that this file draws sit on the hair at this height.
 */
const HAIR_TOPS: Record<string, number> = {
    bigHair: 13,
    bob: 20,
    bun: 0,
    curly: 10,
    curvy: 16,
    dreads: 14,
    dreads01: 19,
    dreads02: 0,
    frida: 12,
    frizzle: 9,
    fro: 0,
    froBand: 0,
    longButNotTooLong: 18,
    miaWallace: 20,
    shaggy: 23,
    shaggyMullet: 24,
    shavedSides: 8,
    shortCurly: 9,
    shortFlat: 17,
    shortRound: 26,
    shortWaved: 10,
    sides: 74,
    straight01: 15,
    straight02: 18,
    straightAndStrand: 18,
    theCaesar: 35,
    theCaesarAndSidePart: 35,
};

/** The top of the head in the Avataaars picture. */
const HEAD_TOP = 36;

/** Whether the hat is one from Avataaars, which hides the hair. */
export function hidesHair(hat: string): boolean {
    return STYLE_HATS.includes(hat);
}

export function usesHatColor(hat: string): boolean {
    return COLORED_HATS.includes(hat);
}

/**
 * The full SVG markup of the avatar.
 */
export function avatarSvg(
    choices: AvatarChoices,
    view: AvatarView = 'full',
): string {
    const figure = new Avatar(style, figureOptions(choices))
        .toString()
        .replace(/<metadata[\s\S]*?<\/metadata>/, '')
        .replace(/<!--[\s\S]*?-->/g, '')
        .replace('<svg ', `<svg width="${SIZE}" height="${SIZE}" `);

    const decorations = new Set(choices.decorations);
    const baseline =
        Math.min(HAIR_TOPS[choices.hair] ?? HEAD_TOP, HEAD_TOP) + 14;

    return [
        `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${VIEWS[view]}">`,
        `<rect width="${SIZE}" height="${SIZE}" fill="${choices.background}"/>`,
        decorations.has('rainbow') ? rainbow() : '',
        `<g transform="translate(${FIGURE_X} ${FIGURE_Y}) scale(${FIGURE_SCALE})">`,
        figure,
        decorations.has('cheeks') ? cheeks() : '',
        decorations.has('freckles') ? freckles() : '',
        `<g transform="translate(140 ${baseline}) scale(1.15) translate(-140 ${-baseline})">`,
        hat(choices, baseline),
        '</g>',
        '</g>',
        decorations.has('sparkles') ? sparkles() : '',
        decorations.has('hearts') ? hearts() : '',
        decorations.has('stars') ? stars() : '',
        '</svg>',
    ].join('');
}

/**
 * The avatar as a data URI, for the src of an image.
 */
export function avatarDataUri(
    choices: AvatarChoices,
    view: AvatarView = 'full',
): string {
    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(avatarSvg(choices, view))}`;
}

function figureOptions(choices: AvatarChoices) {
    const styleHat = hidesHair(choices.hat);
    const glasses = choices.glasses !== 'none';

    return {
        seed: 'quizit',
        topVariant: styleHat ? choices.hat : choices.hair,
        topProbability: 100,
        hairColor: choices.hairColor,
        hatColor: choices.hatColor,
        skinColor: choices.skin,
        eyesVariant: choices.eyes,
        eyebrowsVariant: choices.eyebrows,
        mouthVariant: choices.mouth,
        accessoriesVariant: glasses ? choices.glasses : 'round',
        accessoriesProbability: glasses ? 100 : 0,
        accessoriesColor: choices.glassesColor,
        facialHairProbability: 0,
        clothesVariant: choices.clothes,
        clothesColor: choices.clothesColor,
        clothesGraphicVariant: choices.shirtPicture,
    };
}

/**
 * The hats that this file draws, in the Avataaars picture's coordinates. The baseline is
 * where the hat meets the hair.
 */
function hat(choices: AvatarChoices, y: number): string {
    switch (choices.hat) {
        case 'crown':
            return crown(y);
        case 'partyHat':
            return partyHat(y, choices.hatColor);
        case 'catEars':
            return catEars(y, choices.hairColor);
        case 'bunnyEars':
            return bunnyEars(y);
        case 'unicornHorn':
            return unicornHorn(y);
        case 'halo':
            return halo(y);
        case 'propellerCap':
            return propellerCap(y, choices.hatColor);
        default:
            return '';
    }
}

function crown(y: number): string {
    const points = [
        [101, y + 2],
        [96, y - 34],
        [118, y - 16],
        [140, y - 42],
        [162, y - 16],
        [184, y - 34],
        [179, y + 2],
    ]
        .map(([x, py]) => `${x},${py}`)
        .join(' ');

    return [
        `<polygon points="${points}" fill="#ffc83d" stroke="#e09f00" stroke-width="3" stroke-linejoin="round"/>`,
        `<rect x="100" y="${y - 9}" width="80" height="11" rx="2" fill="#f5b400"/>`,
        `<circle cx="96" cy="${y - 36}" r="5" fill="#fff1a8"/>`,
        `<circle cx="140" cy="${y - 44}" r="5" fill="#fff1a8"/>`,
        `<circle cx="184" cy="${y - 36}" r="5" fill="#fff1a8"/>`,
        `<circle cx="118" cy="${y - 3}" r="4" fill="#ff4d6d"/>`,
        `<circle cx="140" cy="${y - 3}" r="5" fill="#4f8df7"/>`,
        `<circle cx="162" cy="${y - 3}" r="4" fill="#2fbf71"/>`,
    ].join('');
}

function partyHat(y: number, color: string): string {
    return [
        `<g transform="rotate(-12 140 ${y})">`,
        `<polygon points="115,${y + 6} 165,${y + 6} 140,${y - 46}" fill="${color}" stroke="#00000022" stroke-width="2" stroke-linejoin="round"/>`,
        `<circle cx="131" cy="${y - 6}" r="4" fill="#ffffffcc"/>`,
        `<circle cx="151" cy="${y - 2}" r="4" fill="#ffffffcc"/>`,
        `<circle cx="144" cy="${y - 22}" r="4" fill="#ffffffcc"/>`,
        `<circle cx="138" cy="${y - 33}" r="3" fill="#ffffffcc"/>`,
        `<path d="M112 ${y + 6} l7 -6 l7 6 l7 -6 l7 6 l7 -6 l7 6 l7 -6 l7 6" fill="none" stroke="#ffd166" stroke-width="4" stroke-linejoin="round"/>`,
        `<circle cx="140" cy="${y - 48}" r="8" fill="#ffd166"/>`,
        '</g>',
    ].join('');
}

function catEars(y: number, color: string): string {
    const ear = (flip: boolean): string => {
        const x = (value: number): number => (flip ? SIZE - value : value);

        return [
            `<polygon points="${x(94)},${y + 16} ${x(100)},${y - 30} ${x(132)},${y}" fill="${color}" stroke="#00000033" stroke-width="2" stroke-linejoin="round"/>`,
            `<polygon points="${x(102)},${y + 8} ${x(105)},${y - 16} ${x(122)},${y + 1}" fill="#ffadc6"/>`,
        ].join('');
    };

    return ear(false) + ear(true);
}

function bunnyEars(y: number): string {
    const ear = (x: number, angle: number): string =>
        [
            `<g transform="rotate(${angle} ${x} ${y + 4})">`,
            `<ellipse cx="${x}" cy="${y - 24}" rx="12" ry="32" fill="#ffffff" stroke="#d6d9e0" stroke-width="2"/>`,
            `<ellipse cx="${x}" cy="${y - 20}" rx="5.5" ry="22" fill="#ffc2d6"/>`,
            '</g>',
        ].join('');

    return ear(120, -14) + ear(160, 14);
}

function unicornHorn(y: number): string {
    return [
        `<polygon points="128,${y + 6} 152,${y + 6} 140,${y - 46}" fill="#ffe27a" stroke="#f2b705" stroke-width="2.5" stroke-linejoin="round"/>`,
        `<path d="M131 ${y - 6} L150 ${y - 12} M134 ${y - 20} L148 ${y - 24} M137 ${y - 33} L145 ${y - 35}" stroke="#f2b705" stroke-width="2.5" stroke-linecap="round"/>`,
        `<circle cx="122" cy="${y + 6}" r="6" fill="#ff8fc7"/>`,
        `<circle cx="158" cy="${y + 6}" r="6" fill="#a78bfa"/>`,
        `<circle cx="122" cy="${y + 6}" r="2.5" fill="#ffe27a"/>`,
        `<circle cx="158" cy="${y + 6}" r="2.5" fill="#ffe27a"/>`,
    ].join('');
}

function halo(y: number): string {
    return `<ellipse cx="140" cy="${y - 18}" rx="38" ry="10" fill="none" stroke="#ffd23f" stroke-width="7"/>`;
}

function propellerCap(y: number, color: string): string {
    return [
        `<path d="M94 ${y + 12} A46 38 0 0 1 186 ${y + 12} Z" fill="${color}" stroke="#00000022" stroke-width="2"/>`,
        `<path d="M140 ${y + 12} L140 ${y - 26}" stroke="#ffffff99" stroke-width="5"/>`,
        `<rect x="137.5" y="${y - 40}" width="5" height="16" fill="#6b7280"/>`,
        `<ellipse cx="123" cy="${y - 41}" rx="17" ry="5" fill="#ff5c5c"/>`,
        `<ellipse cx="157" cy="${y - 41}" rx="17" ry="5" fill="#4f8df7"/>`,
        `<circle cx="140" cy="${y - 41}" r="5" fill="#ffd166"/>`,
    ].join('');
}

function cheeks(): string {
    return [
        '<ellipse cx="102" cy="136" rx="11" ry="7" fill="#ff6b8b" opacity="0.45"/>',
        '<ellipse cx="178" cy="136" rx="11" ry="7" fill="#ff6b8b" opacity="0.45"/>',
    ].join('');
}

function freckles(): string {
    const dots = [
        [-7, -3],
        [0, 1],
        [7, -2],
        [-3, 6],
        [4, 7],
    ];

    return [102, 178]
        .flatMap((cx) =>
            dots.map(
                ([dx, dy]) =>
                    `<circle cx="${cx + dx}" cy="${128 + dy}" r="1.8" fill="#9a5b3c" opacity="0.75"/>`,
            ),
        )
        .join('');
}

function rainbow(): string {
    const colors = [
        '#ff5c5c',
        '#ff9f1c',
        '#ffd23f',
        '#2fbf71',
        '#4f8df7',
        '#9b6bff',
    ];

    return colors
        .map((color, index) => {
            const r = 132 - index * 12;

            return `<path d="M${140 - r} ${SIZE} V200 A${r} ${r} 0 0 1 ${140 + r} 200 V${SIZE}" fill="none" stroke="${color}" stroke-width="12.5"/>`;
        })
        .join('');
}

const CORNERS = [
    [36, 46, 1],
    [244, 38, 0.75],
    [252, 122, 0.6],
    [26, 132, 0.7],
    [226, 82, 0.45],
] as const;

function sparkles(): string {
    return CORNERS.map(([x, y, s]) => {
        const r = 16 * s;

        return `<path d="M${x} ${y - r} Q${x} ${y} ${x + r} ${y} Q${x} ${y} ${x} ${y + r} Q${x} ${y} ${x - r} ${y} Q${x} ${y} ${x} ${y - r} Z" fill="#ffcd3c" stroke="#ffffff" stroke-width="1.5"/>`;
    }).join('');
}

function hearts(): string {
    return CORNERS.map(
        ([x, y, s]) =>
            `<path transform="translate(${x} ${y}) scale(${s * 1.3})" d="M0 9 C-14 0 -10 -11 -4 -11 C-1 -11 0 -8 0 -7 C0 -8 1 -11 4 -11 C10 -11 14 0 0 9 Z" fill="#ff5d8f" stroke="#ffffff" stroke-width="1.2"/>`,
    ).join('');
}

function stars(): string {
    const points = Array.from({ length: 10 }, (_, index) => {
        const angle = (Math.PI / 5) * index - Math.PI / 2;
        const r = index % 2 === 0 ? 12 : 5;

        return `${(Math.cos(angle) * r).toFixed(2)},${(Math.sin(angle) * r).toFixed(2)}`;
    }).join(' ');

    return CORNERS.map(
        ([x, y, s]) =>
            `<polygon transform="translate(${x} ${y}) scale(${s * 1.3})" points="${points}" fill="#ffd23f" stroke="#f4a300" stroke-width="1.5" stroke-linejoin="round"/>`,
    ).join('');
}

/**
 * Faces that the avatar makes while a student studies: heart eyes for a right answer, a
 * surprised "Oh!" for a miss, and a cheer or a wink for a test score.
 */
const MOODS = {
    right: { eyes: 'hearts', eyebrows: 'raisedExcited', mouth: 'smile' },
    wrong: { eyes: 'surprised', eyebrows: 'raisedExcited', mouth: 'disbelief' },
    cheer: { eyes: 'happy', eyebrows: 'raisedExcitedNatural', mouth: 'smile' },
    wink: { eyes: 'wink', eyebrows: 'default', mouth: 'twinkle' },
} as const;

export type AvatarMood = keyof typeof MOODS;

/**
 * The avatar with the face of a mood in place of its own face.
 */
export function withMood(
    choices: AvatarChoices,
    mood: AvatarMood | null,
): AvatarChoices {
    return mood ? { ...choices, ...MOODS[mood] } : choices;
}
