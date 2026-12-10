<?php declare(strict_types=1);

namespace Concept\Components\DebugBar\Support;

use Concept\Extensions\Telemetry\Contracts\TelemetryItemInterface;
use DateTimeImmutable;

trait DataFormatterTrait
{
    private function formatStartedAt(?float $startedAt): string
    {
        if ($startedAt === null) {
            return '-';
        }

        $date = DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', $startedAt));
        if ($date === false) {
            return (string) $startedAt;
        }

        return $date->format('Y-m-d H:i:s.v');
    }

    private function getContextAttribute(TelemetryItemInterface $telemetryItem, string $attribute): string
    {
        $value = $telemetryItem->getContext()[$attribute] ?? null;

        return is_scalar($value) ? (string) $value : '';
    }

    public function formatDuration(?float $seconds): string
    {
        if ($seconds === null) {
            return '-';
        }

        if ($seconds < 0.0001) {
            return round($seconds * 1000000, 2) . 'μs';
        }

        if ($seconds < 0.1) {
            return round($seconds * 1000, 2) . 'ms';
        }

        return round($seconds, 2) . 's';
    }

    /** Eloquent query time is milliseconds. */
    private function formatMilliseconds(float $milliseconds): string
    {
        return sprintf('%sms', $milliseconds);
    }
}
