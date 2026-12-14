import confetti from 'canvas-confetti';

const COLORS = [
    '#ff5c5c',
    '#ff9f1c',
    '#ffd23f',
    '#2fbf71',
    '#4f8df7',
    '#9b6bff',
    '#ff5d8f',
];

/**
 * A short burst of confetti from both bottom corners, for a big moment such as a perfect
 * test. The confetti floats above the page, so it keeps falling when the page changes.
 * It does nothing when the device asks for less motion.
 */
export function celebrate(): void {
    const burst = {
        particleCount: 80,
        spread: 70,
        startVelocity: 60,
        ticks: 220,
        zIndex: 100,
        colors: COLORS,
        disableForReducedMotion: true,
    };

    void confetti({ ...burst, angle: 60, origin: { x: 0, y: 0.9 } });
    void confetti({ ...burst, angle: 120, origin: { x: 1, y: 0.9 } });
}
