<?php declare(strict_types=1);

namespace Concept\Components\Health\Support;

final readonly class HealthReport
{
    /**
     * @param list<HealthCheckOutcome> $outcomes
     */
    public function __construct(
        public array $outcomes,
    ) {}

    /**
     * @return array{ok: int, warning: int, fail: int, skip: int}
     */
    public function counts(): array
    {
        $counts = [
            HealthStatus::Ok->value => 0,
            HealthStatus::Warning->value => 0,
            HealthStatus::Fail->value => 0,
            HealthStatus::Skip->value => 0,
        ];

        foreach ($this->outcomes as $outcome) {
            $counts[$outcome->result->status->value]++;
        }

        return $counts;
    }

    /**
     * Unified payload for CLI / future HTTP.
     *
     * @return array{
     *     passed: bool,
     *     counts: array{ok: int, warning: int, fail: int, skip: int},
     *     checks: list<array{name: string, status: string, message: string, details: array<string, scalar|null>}>
     * }
     */
    public function toArray(bool $strict = false): array
    {
        return [
            'passed' => $this->passed($strict),
            'counts' => $this->counts(),
            'checks' => array_map(
                static fn(HealthCheckOutcome $outcome): array => [
                    'name' => $outcome->name,
                    'status' => $outcome->result->status->value,
                    'message' => $outcome->result->message,
                    'details' => $outcome->result->details,
                ],
                $this->outcomes,
            ),
        ];
    }

    public function hasFailures(): bool
    {
        foreach ($this->outcomes as $outcome) {
            if ($outcome->result->status === HealthStatus::Fail) {
                return true;
            }
        }

        return false;
    }

    public function hasWarnings(): bool
    {
        foreach ($this->outcomes as $outcome) {
            if ($outcome->result->status === HealthStatus::Warning) {
                return true;
            }
        }

        return false;
    }

    public function passed(bool $strict = false): bool
    {
        if ($this->hasFailures()) {
            return false;
        }

        if ($strict && $this->hasWarnings()) {
            return false;
        }

        return true;
    }
}
