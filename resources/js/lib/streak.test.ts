import { describe, expect, it } from 'vitest';
import { computeStreak, isStreakMilestone } from '@/lib/streak';

// Study times in the runner's own time zone, at noon on each day.
function at(year: number, month: number, day: number): string {
    return new Date(year, month - 1, day, 12).toISOString();
}

const now = new Date(2026, 11, 6, 18);

describe('computeStreak', () => {
    it('counts days in a row up to today', () => {
        const streak = computeStreak(
            [at(2026, 12, 4), at(2026, 12, 5), at(2026, 12, 6)],
            now,
        );

        expect(streak).toMatchObject({
            current: 3,
            longest: 3,
            studiedToday: true,
        });
    });

    it('keeps the streak alive until today is over', () => {
        expect(
            computeStreak([at(2026, 12, 4), at(2026, 12, 5)], now),
        ).toMatchObject({ current: 2, studiedToday: false });
    });

    it('breaks after a whole day without study, but keeps the longest run', () => {
        const streak = computeStreak(
            [
                at(2026, 11, 28),
                at(2026, 11, 29),
                at(2026, 11, 30),
                at(2026, 12, 1),
                at(2026, 12, 4),
            ],
            now,
        );

        expect(streak).toMatchObject({ current: 0, longest: 4 });
    });

    it('counts a month change as days in a row', () => {
        expect(
            computeStreak(
                [at(2026, 11, 30), at(2026, 12, 1)],
                new Date(2026, 11, 1, 20),
            ).current,
        ).toBe(2);
    });

    it('shows the last seven days, ending today', () => {
        const { week } = computeStreak(
            [at(2026, 12, 6), at(2026, 11, 30)],
            now,
        );

        expect(week.map((day) => day.key)).toEqual([
            '2026-11-30',
            '2026-12-01',
            '2026-12-02',
            '2026-12-03',
            '2026-12-04',
            '2026-12-05',
            '2026-12-06',
        ]);
        expect(week.map((day) => day.studied)).toEqual([
            true,
            false,
            false,
            false,
            false,
            false,
            true,
        ]);
    });
});

describe('isStreakMilestone', () => {
    it('picks out the streak lengths that get confetti', () => {
        expect(isStreakMilestone(7)).toBe(true);
        expect(isStreakMilestone(30)).toBe(true);
        expect(isStreakMilestone(8)).toBe(false);
        expect(isStreakMilestone(0)).toBe(false);
    });
});
