<?php declare(strict_types=1);

namespace Concept\Components\Health\Support;

enum HealthStatus: string
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Fail = 'fail';
    case Skip = 'skip';
}
