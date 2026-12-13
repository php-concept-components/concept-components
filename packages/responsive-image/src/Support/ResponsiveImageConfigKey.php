<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Support;

final class ResponsiveImageConfigKey
{
    public const string THUMBS_ENABLED = 'responsive_image.thumbs.enabled';
    public const string THUMBS_WIDTHS = 'responsive_image.thumbs.widths';
    public const string THUMBS_URL_PREFIX = 'responsive_image.thumbs.url_prefix';
    public const string THUMBS_QUALITY = 'responsive_image.thumbs.quality';
    public const string THUMBS_CACHE_DIR = 'responsive_image.thumbs.cache_dir';
    public const string SRCSET_ENABLED = 'responsive_image.srcset.enabled';
    public const string SRCSET_LAZY = 'responsive_image.srcset.lazy';
    public const string SRCSET_DEFAULT_SIZES = 'responsive_image.srcset.default_sizes';
    public const string PUBLIC_MAP = 'responsive_image.public_map';
}
