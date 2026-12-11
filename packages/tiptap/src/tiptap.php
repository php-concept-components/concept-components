<?php declare(strict_types=1);

/**
 * Defaults for the TipTap component. App may override via config/tiptap.php
 * and/or .env (see TipTapConfigKey).
 */
return [
    'tiptap' => [
        // Pinned jsDelivr ESM version for @tiptap/core + @tiptap/starter-kit
        'cdn_version' => '3.35.2',
        'placeholder' => 'Start writing…',
        // Public URL path after `components:publish-assets` (leading slash)
        'asset_base' => '/components/tiptap',
    ],
];
