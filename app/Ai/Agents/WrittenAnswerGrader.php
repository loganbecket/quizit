<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

/**
 * Decides whether typed answers on a practice test are right, allowing for typos and
 * different wording. The prompt is a JSON list of items; the reply has one true or
 * false for each item, in the same order.
 */
#[Provider(Lab::Ollama)]
#[Temperature(0)]
#[MaxTokens(400)]
#[Timeout(90)]
final class WrittenAnswerGrader implements Agent, HasProviderOptions, HasStructuredOutput
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): string
    {
        return <<<'TEXT'
        You grade typed answers on a flashcard practice test. Each item has the question that the student saw, the answer key, and the student's answer.

        Mark an answer correct when it shows that the student knows the answer:
        - Accept spelling mistakes and typos: one or two wrong, missing, extra, or swapped letters in an otherwise right answer, such as "Apolo" for "Apollo", "Paria Potestas" for "Patria Potestas", or "Prometheus Theft" for "Prometheus' Theft".
        - Accept a different wording with the same meaning, such as "a slave who was freed" for "A slave who has been set free".
        - Accept an answer that gives the key idea of a long answer key, even if it leaves out details.
        - Ignore capital letters, accents, punctuation, and articles such as "a" or "the".

        Mark an answer wrong when:
        - It names a different person, place, thing, or idea, even if that one is related, such as "Remus" for "Romulus" or "Toga Virilis" for "Toga Praetexta".
        - It is too vague to show that the student knows this specific answer.
        - It is blank, a guess like "idk", or unrelated text.

        Return "correct" as a list with one true or false for each item, in the same order as the items.
        TEXT;
    }

    /**
     * Get the agent's structured output schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'correct' => $schema->array()->items($schema->boolean())->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function providerOptions(Lab|string $provider): array
    {
        return array_filter([
            'num_ctx' => (int) config('services.answer_grader.context_tokens'),
            'keep_alive' => config('services.answer_grader.keep_alive'),
        ], fn (mixed $value): bool => $value !== null);
    }
}
