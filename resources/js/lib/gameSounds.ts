import { useLocalStorage } from '@vueuse/core';

/** Whether the games play sounds. The choice is kept in this browser. */
export const soundOn = useLocalStorage('quizit-game-sound', true);

let context: AudioContext | null = null;

/**
 * Play a short beep. Browsers allow sound only after the student clicks or taps, and
 * every game starts with a click on "Start game", so the first beep is never blocked.
 */
function tone(
    frequency: number,
    seconds: number,
    {
        delay = 0,
        type = 'sine',
        volume = 0.12,
    }: {
        delay?: number;
        type?: OscillatorType;
        volume?: number;
    } = {},
): void {
    if (!soundOn.value || typeof AudioContext === 'undefined') {
        return;
    }

    context ??= new AudioContext();
    void context.resume();

    const start = context.currentTime + delay;
    const oscillator = context.createOscillator();
    const gain = context.createGain();

    oscillator.type = type;
    oscillator.frequency.setValueAtTime(frequency, start);
    gain.gain.setValueAtTime(volume, start);
    gain.gain.exponentialRampToValueAtTime(0.0001, start + seconds);
    oscillator.connect(gain).connect(context.destination);
    oscillator.start(start);
    oscillator.stop(start + seconds);
}

export const sounds = {
    start(): void {
        tone(523, 0.1);
        tone(784, 0.15, { delay: 0.1 });
    },
    right(): void {
        tone(660, 0.08);
        tone(990, 0.12, { delay: 0.07 });
    },
    wrong(): void {
        tone(180, 0.25, { type: 'square', volume: 0.06 });
    },
    explode(): void {
        tone(120, 0.3, { type: 'sawtooth', volume: 0.08 });
        tone(80, 0.3, { type: 'triangle', delay: 0.05 });
    },
    gameOver(): void {
        tone(523, 0.18);
        tone(392, 0.18, { delay: 0.18 });
        tone(262, 0.35, { delay: 0.36 });
    },
    newBest(): void {
        [523, 659, 784, 1047].forEach((frequency, index) =>
            tone(frequency, 0.18, { delay: index * 0.12 }),
        );
    },
};
