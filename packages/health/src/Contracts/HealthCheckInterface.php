<?php declare(strict_types=1);

namespace Concept\Components\Health\Contracts;

use Concept\Components\Health\Support\HealthResult;

interface HealthCheckInterface
{
    public function name(): string;

    public function run(): HealthResult;
}
