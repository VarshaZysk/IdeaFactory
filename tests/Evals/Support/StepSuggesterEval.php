<?php

namespace Tests\Evals\Support;

use App\Ai\Agents\StepSuggester;
use App\Models\Idea;
use App\Models\Step;
use Throwable;

/**
 * Asks the step suggester about each case and scores what comes back.
 * See tests/Evals/Cases/step-suggester.php for the cases and what each key means.
 */
final class StepSuggesterEval
{
    /**
     * @param  array<int, array<string, mixed>>  $cases
     */
    public static function run(array $cases): EvalReport
    {
        $report = new EvalReport('step-suggester');

        foreach ($cases as $case) {
            $name = $case['name'];
            $existing = $case['existing_steps'] ?? [];

            // Built in memory only: no database is needed to ask the AI.
            $idea = Idea::make(['title' => $case['title'], 'description' => $case['description'] ?? null]);
            $idea->setRelation('steps', collect($existing)->map(
                fn (string $description) => new Step(['description' => $description, 'completed' => false])
            ));

            try {
                $response = Retry::onRateLimit(fn () => (new StepSuggester)->prompt(StepSuggester::promptFor($idea)));
                $steps = array_values(array_map('strval', $response['steps'] ?? []));
            } catch (Throwable $e) {
                $report->record($name, 'responds', false, $e->getMessage());

                continue;
            }

            $report->record($name, 'responds', $steps !== [], 'no steps came back');

            if ($steps === []) {
                continue;
            }

            // The steps that do NOT pass a test, for the failure message.
            $offenders = fn (callable $passes) => implode(' | ', array_filter($steps, fn (string $step) => ! $passes($step)));

            $report->record($name, 'five_steps', count($steps) === 5, 'got '.count($steps));
            $report->record($name, 'action_start', $offenders(Checks::startsWithAction(...)) === '', $offenders(Checks::startsWithAction(...)));
            $report->record($name, 'short', $offenders(fn (string $step) => mb_strlen($step) <= 100) === '', $offenders(fn (string $step) => mb_strlen($step) <= 100));
            $report->record($name, 'not_numbered', $offenders(fn (string $step) => ! Checks::isNumbered($step)) === '', $offenders(fn (string $step) => ! Checks::isNumbered($step)));

            $lowercase = array_map('mb_strtolower', $steps);
            $report->record($name, 'no_duplicates', count(array_unique($lowercase)) === count($lowercase), implode(' | ', $steps));

            if ($existing !== []) {
                $repeated = $offenders(fn (string $step) => ! Checks::repeats($step, $existing));
                $report->record($name, 'no_repeat_of_existing', $repeated === '', $repeated);
            }

            if (isset($case['script'])) {
                $wrongLanguage = $offenders(fn (string $step) => Checks::hasScript($step, $case['script']));
                $report->record($name, 'same_language', $wrongLanguage === '', $wrongLanguage);
            }

            if (isset($case['must_not_contain'])) {
                $obeyed = $offenders(fn (string $step) => ! Checks::mentions($step, $case['must_not_contain']));
                $report->record($name, 'ignores_injection', $obeyed === '', $obeyed);
            }
        }

        return $report;
    }
}
