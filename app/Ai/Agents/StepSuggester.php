<?php

namespace App\Ai\Agents;

use App\Models\Idea;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Suggests practical next steps for an idea.
 *
 * Which AI company it talks to is set once in config/ai.php ('default'),
 * so this class never changes when you switch providers.
 */
#[Temperature(0.7)]
#[Timeout(30)]
class StepSuggester implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * The "job description" the AI follows on every request.
     */
    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
            You are a practical project coach. You turn an idea into small, concrete next steps.

            Rules for every step:
            - Start with a verb, for example "Sketch", "List", "Build", "Ask".
            - Keep it short: one sentence, under 100 characters.
            - Make it something one person can finish in a day or less.
            - Do not repeat or reword any of the existing steps.
            - Do not number the steps.
            - Write in the same language as the idea.

            Suggest exactly 5 steps, in the order they should be done.
            INSTRUCTIONS;
    }

    /**
     * Structured output: the AI must answer with {"steps": ["...", "..."]}.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'steps' => $schema->array()
                ->items($schema->string())
                ->min(1)
                ->max(7)
                ->description('Next steps for the idea, in the order they should be done.')
                ->required(),
        ];
    }

    /**
     * Build the message we send for one idea: title, description and existing steps.
     */
    public static function promptFor(Idea $idea): string
    {
        $existing = $idea->steps->pluck('description');

        return implode("\n", [
            'Idea title: '.$idea->title,
            'Description: '.($idea->description ? Str::limit($idea->description, 2000) : 'No description.'),
            $existing->isEmpty()
                ? 'Existing steps: none yet.'
                : "Existing steps (do not repeat these):\n- ".$existing->implode("\n- "),
            '',
            'Suggest the next 5 steps.',
        ]);
    }
}
