<?php declare(strict_types=1);

/**
 * Defaults for the Responsive Image component. App may override via config/responsive-image.php.
 */
return [
    'responsive_image' => [
        'thumbs' => [
            'enabled' => true,
            'widths' => [320, 640, 960, 1280],
            'url_prefix' => '/thumbs',
            'quality' => 82,
            // Relative to PathManager `public` root
            'cache_dir' => 'thumbs',
        ],
        'srcset' => [
            'enabled' => true,
            'lazy' => true,
            'default_sizes' => '(max-width: 768px) 100vw, 640px',
        ],
        /**
         * Public URL prefix → Flysystem storage name.
         * `/media/foo.png` → storage `media`, path `foo.png`
         * → thumb `/thumbs/640/media/foo.png`
         */
        'public_map' => [
            '/media/' => 'media',
        ],
    ],
];
