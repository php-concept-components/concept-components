<?php declare(strict_types=1);

namespace Concept\Components\DebugBar\Support;

/** Shared config keys for the DebugBar component (app lists collectors via mergeDefaults). */
final class DebugBarConfigKey
{
    /** @see list<class-string<\DebugBar\DataCollector\DataCollectorInterface>> */
    public const string COLLECTORS = 'debug_bar.collectors';
}
