/**
 * Turn a date into a local day key, such as "2026-12-06".
 */
export function dayKey(date: Date): string {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

function addDays(date: Date, days: number): Date {
    const copy = new Date(date);
    copy.setDate(copy.getDate() + days);

    return copy;
}

export type Streak = {
    /** Days in a row with study, up to today or yesterday. */
    current: number;
    longest: number;
    studiedToday: boolean;
    /** The last seven days, oldest first, for a row of dots. */
    week: { key: string; label: string; studied: boolean }[];
};

/**
 * Work out the student's daily streak from the hours in which they studied, in their own
 * time zone. A streak stays alive through today until they study, so it only breaks
 * after a whole day without study.
 */
export function computeStreak(
    studyHours: readonly string[],
    now: Date = new Date(),
): Streak {
    const days = new Set(studyHours.map((hour) => dayKey(new Date(hour))));
    const today = dayKey(now);
    const studiedToday = days.has(today);

    let current = 0;
    let cursor = studiedToday ? now : addDays(now, -1);

    while (days.has(dayKey(cursor))) {
        current++;
        cursor = addDays(cursor, -1);
    }

    let longest = 0;
    let run = 0;
    let previous: string | null = null;

    for (const day of [...days].sort()) {
        const [year, month, date] = day.split('-').map(Number);
        const expected =
            previous === null
                ? null
                : dayKey(addDays(new Date(year, month - 1, date), -1));
        run = expected !== null && expected === previous ? run + 1 : 1;
        longest = Math.max(longest, run);
        previous = day;
    }

    const week = Array.from({ length: 7 }, (_, index) => {
        const date = addDays(now, index - 6);

        return {
            key: dayKey(date),
            label: date.toLocaleDateString(undefined, { weekday: 'narrow' }),
            studied: days.has(dayKey(date)),
        };
    });

    return { current, longest, studiedToday, week };
}

/** Streak lengths that get confetti. */
const STREAK_MILESTONES = [3, 7, 14, 30, 50, 100, 200, 365];

export function isStreakMilestone(days: number): boolean {
    return STREAK_MILESTONES.includes(days);
}
