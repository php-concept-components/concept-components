<?php declare(strict_types=1);

/**
 * Collectors are opt-in. The app lists class-strings in debug_bar.collectors
 * (see README). Built-in collectors are registered in the container by
 * DebugBarServiceProvider — bind custom ones in an app provider, then list them.
 */
return [
    'debug_bar' => [
        'collectors' => [],
    ],
];
