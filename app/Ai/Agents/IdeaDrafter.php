<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * "Speak an idea": turns what the user said out loud into a ready-to-save idea
 * with a title, a short description, first steps and (if they mentioned one) a due date.
 *
 * Nothing is saved here. The user checks and edits the draft before creating it.
 */
#[Temperature(0.4)]
#[Timeout(30)]
class IdeaDrafter implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
            You turn a spoken idea into a clear, practical plan.
            The text comes from speech recognition, so it may ramble, repeat itself,
            or contain filler words like "um", "so", "basically". Ignore those.

            Return:
            - title: a short, clear name for the idea, 3 to 8 words, no quotes, no full stop.
            - description: 1 to 3 sentences in plain words explaining the idea and why it matters.
              Write it as the user would ("I want to..."), not about them.
            - steps: 3 to 6 small, concrete first steps, in order.
              Each starts with a verb, is under 100 characters, and can be done in a day or less.
              If the user already listed steps, use theirs (cleaned up) first.
            - due_on: if the user mentioned a deadline or time ("by January", "next Friday",
              "in two weeks"), the date in YYYY-MM-DD, worked out from today's date given below.
              A month alone means the LAST day of that month. If no deadline was mentioned,
              return an empty string. Never invent a deadline.

            Write in the same language the user spoke.
            INSTRUCTIONS;
    }

    /**
     * Structured output: the AI must answer with exactly these fields.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()
                ->description('Short name for the idea, 3 to 8 words.')
                ->required(),
            'description' => $schema->string()
                ->description('1 to 3 sentences describing the idea, in first person.')
                ->required(),
            'steps' => $schema->array()
                ->items($schema->string())
                ->min(1)
                ->max(6)
                ->description('First concrete steps, in order.')
                ->required(),
            'due_on' => $schema->string()
                ->description('Deadline as YYYY-MM-DD, or an empty string if none was mentioned.')
                ->required(),
        ];
    }

    /**
     * The message for one recording. Today's date is included so
     * "by next Friday" can be turned into a real date.
     */
    public static function promptFor(string $transcript): string
    {
        return implode("\n", [
            'Today is '.today()->format('l, Y-m-d').'.',
            '',
            'What the user said:',
            '"""',
            trim($transcript),
            '"""',
        ]);
    }
}
