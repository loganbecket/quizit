<?php

namespace App\Support;

/**
 * The arcade games on a deck's games page. Each one keeps a high score for each student
 * on each deck. Match is also on that page, but it keeps a best time instead.
 */
enum ArcadeGame: string
{
    case FallingWords = 'falling-words';
    case AsteroidTap = 'asteroid-tap';
    case Blitz = 'blitz';

    public function title(): string
    {
        return match ($this) {
            self::FallingWords => __('Falling words'),
            self::AsteroidTap => __('Asteroid tap'),
            self::Blitz => __('60-second blitz'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::FallingWords => __('Pick the definition before the term hits the ground.'),
            self::AsteroidTap => __('Tap the asteroid with the right term before it flies away.'),
            self::Blitz => __('Say "match" or "no match" as fast as you can.'),
        };
    }

    /**
     * The Inertia page that plays the game.
     */
    public function page(): string
    {
        return match ($this) {
            self::FallingWords => 'study/games/FallingWords',
            self::AsteroidTap => 'study/games/AsteroidTap',
            self::Blitz => 'study/games/Blitz',
        };
    }
}
