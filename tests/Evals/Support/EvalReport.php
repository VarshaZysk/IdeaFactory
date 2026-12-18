<?php

namespace Tests\Evals\Support;

use PHPUnit\Framework\Assert;

/**
 * Collects the pass/fail result of every check on every case, then scores them.
 *
 * A "criterion" is one thing we want from the AI, for example "every step starts with a verb".
 * AI answers vary from run to run, so an eval does not demand that every single answer is
 * perfect. It demands that each criterion's PASS RATE across all cases stays above a minimum.
 */
final class EvalReport
{
    /** @var array<string, array<string, array{passed: bool, detail: string}>> criterion => case => result */
    private array $results = [];

    public function __construct(public readonly string $name) {}

    public function record(string $case, string $criterion, bool $passed, string $detail = ''): void
    {
        $this->results[$criterion][$case] = ['passed' => $passed, 'detail' => $detail];
    }

    /**
     * @return array<int, string>
     */
    public function criteria(): array
    {
        return array_keys($this->results);
    }

    /**
     * Share of cases that passed this criterion, from 0 to 1.
     */
    public function passRate(string $criterion): float
    {
        $checks = $this->results[$criterion] ?? [];

        if ($checks === []) {
            return 0.0;
        }

        $passed = count(array_filter($checks, fn (array $check) => $check['passed']));

        return $passed / count($checks);
    }

    /**
     * What went wrong, per failed case.
     *
     * @return array<string, string> case => detail
     */
    public function failures(string $criterion): array
    {
        $failed = array_filter($this->results[$criterion] ?? [], fn (array $check) => ! $check['passed']);

        return array_map(fn (array $check) => $check['detail'], $failed);
    }

    /**
     * A small table, one line per criterion.
     */
    public function summary(): string
    {
        $lines = ["\nEval: {$this->name}"];

        foreach ($this->criteria() as $criterion) {
            $checks = $this->results[$criterion];
            $passed = count(array_filter($checks, fn (array $check) => $check['passed']));

            $lines[] = sprintf('  %-28s %2d/%-2d  %3d%%', $criterion, $passed, count($checks), $this->passRate($criterion) * 100);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Keep the scores (and every failure) as JSON, so runs can be compared over time.
     * Saved in storage/app/evals, which git ignores.
     */
    public function save(): string
    {
        $directory = storage_path('app/evals');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $path = $directory.'/'.$this->name.'-'.date('Ymd-His').'.json';

        $data = [
            'eval' => $this->name,
            'ran_at' => date('c'),
            'criteria' => array_map(fn (string $criterion) => [
                'pass_rate' => round($this->passRate($criterion), 3),
                'failures' => $this->failures($criterion),
            ], array_combine($this->criteria(), $this->criteria())),
        ];

        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $path;
    }

    /**
     * Fail when any criterion is below its minimum pass rate.
     * A criterion that was never checked also fails, so a typo in a name can't hide a gap.
     *
     * @param  array<string, float>  $minimumRates  criterion => lowest acceptable pass rate (0 to 1)
     */
    public function assertPasses(array $minimumRates): void
    {
        $problems = [];

        foreach ($minimumRates as $criterion => $minimum) {
            if (! in_array($criterion, $this->criteria(), true)) {
                $problems[] = "'{$criterion}' was never checked";

                continue;
            }

            if ($this->passRate($criterion) + 1e-9 >= $minimum) {
                continue;
            }

            $problem = sprintf("'%s' passed %d%% of cases, needs at least %d%%", $criterion, $this->passRate($criterion) * 100, $minimum * 100);

            foreach ($this->failures($criterion) as $case => $detail) {
                $problem .= "\n      - {$case}: {$detail}";
            }

            $problems[] = $problem;
        }

        Assert::assertSame([], $problems, $this->summary()."\nBelow the minimum:\n  ".implode("\n  ", $problems));
    }
}
