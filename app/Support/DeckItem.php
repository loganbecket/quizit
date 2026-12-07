<?php

namespace App\Support;

use App\Models\Card;
use App\Models\User;
use App\Models\VocabularyWord;

/**
 * One term in a deck: a card from a set or a word from a course's vocabulary.
 * The key tells them apart, such as "c12" for card 12 and "v5" for word 5.
 */
final readonly class DeckItem
{
    public function __construct(
        public string $key,
        public string $term,
        public string $definition,
        public ?int $cardId = null,
        public ?int $vocabularyWordId = null,
    ) {}

    public static function fromCard(Card $card): self
    {
        return new self('c'.$card->id, $card->term, $card->definition, cardId: $card->id);
    }

    public static function fromWord(VocabularyWord $word): self
    {
        return new self('v'.$word->id, $word->term, $word->definition, vocabularyWordId: $word->id);
    }

    /**
     * Find a term by its key, such as "c12", among the user's own sets and courses.
     */
    public static function findForUser(User $user, string $key): ?self
    {
        $id = (int) substr($key, 1);

        return match ($key[0] ?? '') {
            'c' => ($card = Card::query()->whereKey($id)->whereRelation('studySet', 'user_id', $user->id)->first()) ? self::fromCard($card) : null,
            'v' => ($word = VocabularyWord::query()->whereKey($id)->whereRelation('course', 'user_id', $user->id)->first()) ? self::fromWord($word) : null,
            default => null,
        };
    }

    /**
     * @return array{id: string, term: string, definition: string}
     */
    public function toArray(): array
    {
        return ['id' => $this->key, 'term' => $this->term, 'definition' => $this->definition];
    }
}
