<?php declare(strict_types=1);

/**
 * Defaults for the TipTap component. App may override via config/tiptap.php
 * and/or .env (see TipTapConfigKey).
 */
return [
    'tiptap' => [
        'placeholder' => 'Start writing…',
        // Public URL path after `component:publish-assets` (leading slash)
        'asset_base' => '/components/tiptap',
    ],
];
