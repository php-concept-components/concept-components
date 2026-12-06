<?php declare(strict_types=1);

namespace Concept\Components\Health\Checks;

use Concept\Components\Health\Contracts\HealthCheckInterface;
use Concept\Components\Health\Support\HealthResult;

/** Ensures the app runs in the expected environment. */
final class EnvironmentCheck implements HealthCheckInterface
{
    private const string NAME = 'environment';
    private const string MSG_OK = '%s';
    private const string MSG_FAIL = 'expected [%s], got [%s]';
    private const string DETAIL_EXPECTED = 'Expected';
    private const string DETAIL_ACTUAL = 'Actual';

    public function __construct(
        private readonly string $actualEnvironment,
        private readonly string $expectedEnvironment,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function run(): HealthResult
    {
        $details = [
            self::DETAIL_EXPECTED => $this->expectedEnvironment,
            self::DETAIL_ACTUAL => $this->actualEnvironment,
        ];

        if ($this->actualEnvironment === $this->expectedEnvironment) {
            return HealthResult::ok(
                sprintf(self::MSG_OK, $this->actualEnvironment),
                $details,
            );
        }

        return HealthResult::fail(
            sprintf(
                self::MSG_FAIL,
                $this->expectedEnvironment,
                $this->actualEnvironment,
            ),
            $details,
        );
    }
}
