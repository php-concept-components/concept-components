<?php declare(strict_types=1);

namespace Concept\Components\Health\Support;

/** Shared config keys for the Health component (app/.env override via mergeDefaults). */
final class HealthConfigKey
{
    public const string TOKEN = 'health.token';
    public const string STRICT = 'health.strict';
}
