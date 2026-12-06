<?php declare(strict_types=1);

namespace Concept\Components\Health\Support;

use Concept\Components\Health\Contracts\HealthCheckInterface;
use InvalidArgumentException;
use Throwable;

final class HealthRunner
{
    private const string ERR_UNKNOWN_CHECK = 'Unknown health check "%s". Available: %s';
    private const string ERR_NO_CHECKS = 'No health checks are registered.';
    private const string MSG_CHECK_CRASHED = 'Check crashed: %s';
    private const string DETAIL_EXCEPTION = 'Exception';
    private const string DETAIL_FILE = 'File';

    /**
     * @param list<HealthCheckInterface> $checks
     */
    public function __construct(
        private readonly array $checks,
    ) {}

    /**
     * @return list<HealthCheckInterface>
     */
    public function checks(): array
    {
        return $this->checks;
    }

    public function run(?string $name = null): HealthReport
    {
        $selected = $this->select($name);
        $outcomes = [];

        foreach ($selected as $check) {
            $checkName = $check->name();

            try {
                $result = $check->run();
            } catch (Throwable $e) {
                $result = HealthResult::fail(
                    sprintf(self::MSG_CHECK_CRASHED, $e->getMessage()),
                    [
                        self::DETAIL_EXCEPTION => $e::class,
                        self::DETAIL_FILE => $e->getFile() . ':' . $e->getLine(),
                    ],
                );
            }

            $outcomes[] = new HealthCheckOutcome($checkName, $result);
        }

        return new HealthReport($outcomes);
    }

    /**
     * @return list<HealthCheckInterface>
     */
    private function select(?string $name): array
    {
        if ($this->checks === []) {
            throw new InvalidArgumentException(self::ERR_NO_CHECKS);
        }

        if ($name === null || $name === '') {
            return $this->checks;
        }

        foreach ($this->checks as $check) {
            if ($check->name() === $name) {
                return [$check];
            }
        }

        $available = array_map(
            static fn(HealthCheckInterface $check): string => $check->name(),
            $this->checks,
        );

        throw new InvalidArgumentException(sprintf(
            self::ERR_UNKNOWN_CHECK,
            $name,
            implode(', ', $available),
        ));
    }
}
