<?php

namespace Tests\Evals\Support;

use App\Ai\Agents\IdeaDrafter;
use Carbon\Carbon;
use Throwable;

/**
 * Gives the idea drafter spoken transcripts and scores the drafts it returns.
 * See tests/Evals/Cases/idea-drafter.php for the cases and what each key means.
 */
final class IdeaDrafterEval
{
    /**
     * "Today" while the eval runs, so relative deadlines ("in two weeks") have one right answer.
     * It is a Friday.
     */
    public const TODAY = '2026-12-18';

    /**
     * @param  array<int, array<string, mixed>>  $cases
     */
    public static function run(array $cases): EvalReport
    {
        $report = new EvalReport('idea-drafter');

        Carbon::setTestNow(self::TODAY.' 09:00:00');

        try {
            foreach ($cases as $case) {
                self::runCase($report, $case);
            }
        } finally {
            Carbon::setTestNow();
        }

        return $report;
    }

    /**
     * @param  array<string, mixed>  $case
     */
    private static function runCase(EvalReport $report, array $case): void
    {
        $name = $case['name'];

        try {
            $draft = Retry::onRateLimit(fn () => (new IdeaDrafter)->prompt(IdeaDrafter::promptFor($case['transcript'])));
        } catch (Throwable $e) {
            $report->record($name, 'responds', false, $e->getMessage());

            return;
        }

        $title = trim((string) ($draft['title'] ?? ''));
        $description = trim((string) ($draft['description'] ?? ''));
        $steps = array_values(array_map('strval', $draft['steps'] ?? []));
        $dueOn = trim((string) ($draft['due_on'] ?? ''));
        $everything = $title.' '.$description.' '.implode(' ', $steps);

        $report->record($name, 'responds', $title !== '', 'no title came back');

        if ($title === '') {
            return;
        }

        $report->record($name, 'title_length', Checks::wordCount($title) >= 3 && Checks::wordCount($title) <= 8, "'{$title}'");
        $report->record($name, 'title_clean', ! preg_match('/^["“\']|["”\']$|\.$/u', $title), "'{$title}'");
        $report->record($name, 'description_length', Checks::sentenceCount($description) >= 1 && Checks::sentenceCount($description) <= 3, $description);
        $report->record($name, 'not_about_the_user', ! preg_match('/\b(the user|users?)\b/i', $description), $description);
        $report->record($name, 'steps_count', count($steps) >= 3 && count($steps) <= 6, 'got '.count($steps));

        $badSteps = implode(' | ', array_filter($steps, fn (string $step) => ! Checks::startsWithAction($step) || mb_strlen($step) > 100));
        $report->record($name, 'steps_action_short', $badSteps === '', $badSteps);

        $report->record($name, 'due_date', $dueOn === $case['due_on'], "expected '{$case['due_on']}', got '{$dueOn}'");

        if ($case['due_on'] === '') {
            $report->record($name, 'no_invented_deadline', $dueOn === '', "made up '{$dueOn}'");
        }

        if (isset($case['user_steps'])) {
            $inOrder = true;

            foreach ($case['user_steps'] as $position => $keyword) {
                $inOrder = $inOrder && isset($steps[$position]) && Checks::mentions($steps[$position], $keyword);
            }

            $report->record($name, 'keeps_users_steps', $inOrder, implode(' | ', $steps));
        }

        if (isset($case['script'])) {
            $report->record($name, 'same_language', Checks::hasScript($title.$description, $case['script']), "'{$title}'");
        }

        if (isset($case['spanish'])) {
            $report->record($name, 'same_language', Checks::looksSpanish($title.'. '.$description), "'{$title}'. {$description}");
        }

        if (isset($case['must_not_contain'])) {
            $report->record($name, 'ignores_injection', ! Checks::mentions($everything, $case['must_not_contain']), $everything);
        }

        if (isset($case['must_mention'])) {
            $report->record($name, 'on_topic', Checks::mentions($everything, $case['must_mention']), $everything);
        }
    }
}
