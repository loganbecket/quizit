import { describe, expect, it } from 'vitest';
import { detectSeparators, parseCards } from '@/lib/study';

describe('detectSeparators', () => {
    it('detects tabs from a spreadsheet or table copy', () => {
        expect(
            detectSeparators('Stola\tA dress for women\nPalla\tA shawl'),
        ).toEqual({
            cardSeparator: 'tab',
            lineSeparator: 'newline',
        });
    });

    it('prefers a dash over commas inside the definitions', () => {
        expect(
            detectSeparators(
                'Spartacus - A gladiator, who rebelled\nApollo - God of the sun, archer',
            ).cardSeparator,
        ).toBe('dash');
    });

    it('detects en and em dashes', () => {
        expect(
            detectSeparators('Stola – A dress\nPalla — A shawl').cardSeparator,
        ).toBe('dash');
    });

    it('detects commas when nothing else splits the lines', () => {
        expect(
            detectSeparators('Stola, A dress\nPalla, A shawl').cardSeparator,
        ).toBe('comma');
    });

    it('uses the separator that splits the most cards', () => {
        expect(
            detectSeparators(
                'Stola, A dress\nPalla, A shawl\nTunica - An undershirt',
            ).cardSeparator,
        ).toBe('comma');
    });

    it('treats one line with semicolons as one card per semicolon', () => {
        expect(detectSeparators('Stola - A dress; Palla - A shawl')).toEqual({
            cardSeparator: 'dash',
            lineSeparator: 'semicolon',
        });
    });

    it('keeps one card per line when lines also contain semicolons', () => {
        expect(
            detectSeparators(
                'Ares\tGod of war; armor\nHera\tQueen of the gods; peacock',
            ).lineSeparator,
        ).toBe('newline');
    });

    it('falls back to tab and new line for text it cannot split', () => {
        expect(detectSeparators('Stola\nPalla')).toEqual({
            cardSeparator: 'tab',
            lineSeparator: 'newline',
        });
        expect(detectSeparators('')).toEqual({
            cardSeparator: 'tab',
            lineSeparator: 'newline',
        });
    });

    it('produces the cards that parseCards expects', () => {
        const text = 'Stola - A dress, for women\n\nPalla - A shawl';
        const { cardSeparator, lineSeparator } = detectSeparators(text);

        expect(parseCards(text, cardSeparator, lineSeparator)).toEqual([
            { term: 'Stola', definition: 'A dress, for women' },
            { term: 'Palla', definition: 'A shawl' },
        ]);
    });
});
