<?php declare(strict_types=1);

/**
 * Defaults for the Tags component. App may override via config/tags.php.
 */
return [
    'tags' => [
        /**
         * Named swatches: tag.color stores the key; templates resolve bg/fg.
         *
         * @var array<string, array{bg: string, fg: string}>
         */
        'palette' => [
            'slate' => ['bg' => '#64748b', 'fg' => '#ffffff'],
            'blue' => ['bg' => '#0d6efd', 'fg' => '#ffffff'],
            'indigo' => ['bg' => '#6610f2', 'fg' => '#ffffff'],
            'cyan' => ['bg' => '#0dcaf0', 'fg' => '#053b4a'],
            'teal' => ['bg' => '#20c997', 'fg' => '#053b2e'],
            'green' => ['bg' => '#198754', 'fg' => '#ffffff'],
            'yellow' => ['bg' => '#ffc107', 'fg' => '#212529'],
            'orange' => ['bg' => '#fd7e14', 'fg' => '#212529'],
            'red' => ['bg' => '#dc3545', 'fg' => '#ffffff'],
            'pink' => ['bg' => '#d63384', 'fg' => '#ffffff'],
        ],
        'asset_base' => '/components/tags',
    ],
];
