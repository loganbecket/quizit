import { describe, expect, it } from 'vitest';
import {
    avatarDataUri,
    avatarSvg,
    hidesHair,
    usesHatColor,
    withMood,
} from '@/lib/avatar';
import type { AvatarChoices } from '@/types';

const choices: AvatarChoices = {
    hair: 'bun',
    hairColor: '#ff4fa3',
    skin: '#d08b5b',
    eyes: 'hearts',
    eyebrows: 'raisedExcited',
    mouth: 'tongue',
    glasses: 'none',
    glassesColor: '#8b5cf6',
    hat: 'none',
    hatColor: '#ff488e',
    clothes: 'hoodie',
    clothesColor: '#65c9ff',
    shirtPicture: 'pizza',
    decorations: [],
    background: '#fff3b0',
};

describe('avatarSvg', () => {
    it('draws the person on the chosen background', () => {
        const svg = avatarSvg(choices);

        expect(svg).toMatch(/^<svg xmlns="http:\/\/www.w3.org\/2000\/svg"/);
        expect(svg).toContain('fill="#fff3b0"');
        expect(svg).toContain('#ff4fa3');
        expect(svg).not.toContain('<metadata');
    });

    it('adds a drawn hat on top of the hair', () => {
        const plain = avatarSvg(choices);
        const crowned = avatarSvg({ ...choices, hat: 'crown' });

        expect(crowned).toContain('#ffc83d');
        expect(plain).not.toContain('#ffc83d');
    });

    it('adds each chosen decoration', () => {
        const svg = avatarSvg({
            ...choices,
            decorations: ['rainbow', 'hearts'],
        });

        expect(svg).toContain('#9b6bff');
        expect(svg).toContain('#ff5d8f');
        expect(svg).not.toContain('#ffcd3c');
    });

    it('crops to the head', () => {
        expect(avatarSvg(choices, 'head')).toContain('viewBox="45 33 190 190"');
    });

    it('makes a data URI for an image', () => {
        expect(avatarDataUri(choices)).toMatch(
            /^data:image\/svg\+xml;charset=utf-8,%3Csvg/,
        );
    });
});

describe('hats', () => {
    it('knows which hats hide the hair', () => {
        expect(hidesHair('winterHat04')).toBe(true);
        expect(hidesHair('crown')).toBe(false);
        expect(hidesHair('none')).toBe(false);
    });

    it('knows which hats use the hat color', () => {
        expect(usesHatColor('partyHat')).toBe(true);
        expect(usesHatColor('hijab')).toBe(true);
        expect(usesHatColor('crown')).toBe(false);
    });
});

describe('withMood', () => {
    it('swaps in the face of the mood and keeps everything else', () => {
        const happy = withMood(choices, 'right');

        expect(happy.eyes).toBe('hearts');
        expect(happy.mouth).toBe('smile');
        expect(happy.hair).toBe(choices.hair);
    });

    it('keeps the avatar as it is with no mood', () => {
        expect(withMood(choices, null)).toBe(choices);
    });
});
