<?php declare(strict_types=1);

namespace Concept\Components\Health\Checks;

use Concept\Components\Health\Contracts\HealthCheckInterface;
use Concept\Components\Health\Support\HealthResult;
use InvalidArgumentException;

/** Monitors used disk space percentage for a path. */
final class DiskSpaceCheck implements HealthCheckInterface
{
    private const string NAME = 'disk';
    private const string MSG_OK = '%d%% used';
    private const string MSG_WARNING = 'disk almost full (%d%% used)';
    private const string MSG_FAIL = 'disk space critically low (%d%% used)';
    private const string MSG_UNAVAILABLE = 'unable to read disk space for %s';
    private const string ERR_THRESHOLD_RANGE = 'DiskSpaceCheck thresholds must be between 0 and 100.';
    private const string ERR_THRESHOLD_ORDER = 'DiskSpaceCheck warning threshold must be less than fail threshold.';
    private const string DETAIL_TOTAL = 'Total';
    private const string DETAIL_USED = 'Used';
    private const string DETAIL_FREE = 'Free';

    public function __construct(
        private readonly string $path,
        private readonly int $warningAbovePercentage,
        private readonly int $failAbovePercentage,
    ) {
        if (
            $this->warningAbovePercentage < 0
            || $this->warningAbovePercentage > 100
            || $this->failAbovePercentage < 0
            || $this->failAbovePercentage > 100
        ) {
            throw new InvalidArgumentException(self::ERR_THRESHOLD_RANGE);
        }

        if ($this->warningAbovePercentage >= $this->failAbovePercentage) {
            throw new InvalidArgumentException(self::ERR_THRESHOLD_ORDER);
        }
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function run(): HealthResult
    {
        $total = @disk_total_space($this->path);
        $free = @disk_free_space($this->path);

        if ($total === false || $free === false || $total <= 0.0) {
            return HealthResult::fail(sprintf(self::MSG_UNAVAILABLE, $this->path));
        }

        $used = $total - $free;
        $usedPercentage = (int) round(($used / $total) * 100);
        $details = [
            self::DETAIL_TOTAL => $this->formatBytes($total),
            self::DETAIL_USED => $this->formatBytes($used),
            self::DETAIL_FREE => $this->formatBytes($free),
        ];

        if ($usedPercentage >= $this->failAbovePercentage) {
            return HealthResult::fail(sprintf(self::MSG_FAIL, $usedPercentage), $details);
        }

        if ($usedPercentage >= $this->warningAbovePercentage) {
            return HealthResult::warning(sprintf(self::MSG_WARNING, $usedPercentage), $details);
        }

        return HealthResult::ok(sprintf(self::MSG_OK, $usedPercentage), $details);
    }

    private function formatBytes(float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $value = $bytes;
        $unitIndex = 0;

        while ($value >= 1024.0 && $unitIndex < count($units) - 1) {
            $value /= 1024.0;
            $unitIndex++;
        }

        return sprintf('%.1f %s', $value, $units[$unitIndex]);
    }
}
