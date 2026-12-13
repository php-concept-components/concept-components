<?php declare(strict_types=1);

namespace Concept\Components\Finder\Support;

final class FinderConfigKey
{
    public const string ASSET_BASE = 'finder.asset_base';
    public const string INITIAL_PATH = 'finder.initial_path';
    public const string LOCALES = 'finder.locales';
    public const string THEME = 'finder.theme';
    public const string PUBLIC_LINKS = 'finder.public_links';
    public const string PUBLIC_EXCLUSIONS = 'finder.public_exclusions';
    /** Max upload / save payload in bytes (0 = unlimited). */
    public const string MAX_UPLOAD_BYTES = 'finder.max_upload_bytes';
    /**
     * Allow-list of MIME types / prefixes (`image/`, `application/pdf`).
     * Empty list = any MIME allowed.
     */
    public const string ALLOWED_MIMES = 'finder.allowed_mimes';
    /** Sanitize basenames on upload / create-file / rename. */
    public const string NORMALIZE_FILENAMES = 'finder.normalize_filenames';
}
