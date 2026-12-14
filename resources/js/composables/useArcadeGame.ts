import { computed, ref } from 'vue';
import { react } from '@/lib/avatarReaction';
import { celebrate } from '@/lib/confetti';
import { sounds } from '@/lib/gameSounds';
import { STARTING_LIVES, playableCards } from '@/lib/games';
import type { ArcadeGameInfo } from '@/lib/games';
import { postJson } from '@/lib/http';
import type { DeckCard } from '@/types';

export type ArcadeGameProps = {
    cards: DeckCard[];
    // Keys of the terms to play with, such as the newest words. Empty means all of them.
    // A game on chosen terms keeps no high score.
    focus: string[];
    game: ArcadeGameInfo;
    best: number | null;
};

export type GamePhase = 'ready' | 'playing' | 'finished';

/**
 * What every arcade game keeps track of: the score, lives, the terms that the student
 * missed, and the high score. `finish` saves the score and says whether it is a new best.
 */
export function useArcadeGame(props: ArcadeGameProps) {
    const phase = ref<GamePhase>('ready');
    const score = ref(0);
    const lives = ref(STARTING_LIVES);
    const correct = ref(0);
    const missed = ref<DeckCard[]>([]);
    const best = ref<number | null>(props.best);
    const previousBest = ref<number | null>(null);
    const isNewBest = ref(false);

    // The cards that questions come from, and the whole deck for wrong answers.
    const pool = computed(() => playableCards(props.cards, props.focus));
    const deck = computed(() => playableCards(props.cards));

    function start(): void {
        score.value = 0;
        lives.value = STARTING_LIVES;
        correct.value = 0;
        missed.value = [];
        isNewBest.value = false;
        phase.value = 'playing';
        sounds.start();
    }

    function scoreRight(points: number): void {
        score.value += points;
        correct.value++;
        sounds.right();
        react('right');
    }

    /**
     * Count a miss. In a game with lives, it costs one, and the last one ends the game.
     * Returns whether the game goes on.
     */
    function scoreMiss(card: DeckCard, { costsLife = true } = {}): boolean {
        if (!missed.value.some((other) => other.id === card.id)) {
            missed.value.push(card);
        }

        sounds.wrong();
        react('wrong');

        if (!costsLife) {
            return true;
        }

        lives.value--;

        if (lives.value <= 0) {
            void finish();

            return false;
        }

        return true;
    }

    async function finish(): Promise<void> {
        if (phase.value !== 'playing') {
            return;
        }

        phase.value = 'finished';
        previousBest.value = best.value;
        const missCount = missed.value.length;

        if (props.focus.length) {
            sounds.gameOver();

            return;
        }

        try {
            const result = await postJson<{
                best: number;
                is_new_best: boolean;
            }>(props.game.scoresUrl, {
                score: score.value,
                correct: correct.value,
                missed: missCount,
            });
            best.value = result.best;
            isNewBest.value = result.is_new_best;
        } catch {
            // The score just isn't saved. Compare with the high score on this page instead.
            isNewBest.value = best.value === null || score.value > best.value;
            best.value = Math.max(best.value ?? score.value, score.value);
        }

        if (isNewBest.value && score.value > 0) {
            sounds.newBest();
            celebrate();
        } else {
            sounds.gameOver();
        }
    }

    return {
        phase,
        score,
        lives,
        correct,
        missed,
        best,
        previousBest,
        isNewBest,
        pool,
        deck,
        start,
        scoreRight,
        scoreMiss,
        finish,
    };
}
