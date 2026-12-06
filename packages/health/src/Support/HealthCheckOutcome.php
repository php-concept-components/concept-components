<?php declare(strict_types=1);

namespace Concept\Components\Health\Support;

/** One check execution: name + unified HealthResult payload. */
final readonly class HealthCheckOutcome
{
    public function __construct(
        public string $name,
        public HealthResult $result,
    ) {}
}
