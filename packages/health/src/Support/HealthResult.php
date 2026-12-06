<?php declare(strict_types=1);

namespace Concept\Components\Health\Support;

final readonly class HealthResult
{
    /**
     * @param array<string, scalar|null> $details
     */
    public function __construct(
        public HealthStatus $status,
        public string $message,
        public array $details = [],
    ) {}

    /**
     * @param array<string, scalar|null> $details
     */
    public static function ok(string $message, array $details = []): self
    {
        return new self(HealthStatus::Ok, $message, $details);
    }

    /**
     * @param array<string, scalar|null> $details
     */
    public static function warning(string $message, array $details = []): self
    {
        return new self(HealthStatus::Warning, $message, $details);
    }

    /**
     * @param array<string, scalar|null> $details
     */
    public static function fail(string $message, array $details = []): self
    {
        return new self(HealthStatus::Fail, $message, $details);
    }

    /**
     * @param array<string, scalar|null> $details
     */
    public static function skip(string $message, array $details = []): self
    {
        return new self(HealthStatus::Skip, $message, $details);
    }
}
