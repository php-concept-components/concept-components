<?php declare(strict_types=1);

/**
 * Defaults for the Finder component. App may override via config/finder.php.
 */
return [
    'finder' => [
        'asset_base' => '/components/finder',
        'initial_path' => 'local://',
        // Optional extra UI languages for the switcher (async from published assets).
        // Active language is app.locale / APP_LOCALE; `en` is bundled.
        'locales' => [],
        // VueFinder theme: silver | valorite | midnight | latte | rose | mythril | lime | sky | ocean | palenight | arctic | code
        'theme' => 'arctic',
        'public_links' => [],
        'public_exclusions' => [
            'private://',
        ],
        // Upload / save policy (also applied in the VueFinder UI when possible).
        'max_upload_bytes' => 10485760, // 10 MiB
        'allowed_mimes' => [
            'image/',
            'audio/',
            'video/',
            'application/pdf',
            'text/plain',
            'text/csv',
            'application/zip',
        ],
        // Spaces → `-`, strip path/URL junk; keep Unicode letters (e.g. Cyrillic).
        'normalize_filenames' => true,
    ],
];
