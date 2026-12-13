# Responsive Image

On-demand image thumbs + HTML `srcset` rewriter for Concept.

## URLs

| | |
|---|---|
| Original | `/media/photo.png` (`media://photo.png`) |
| Thumb | `/thumbs/{width}/media/photo.png` |

First request generates and caches under `public/thumbs/…`. Later hits can be served as static files.

## Config

| Key | Default | Meaning |
|-----|---------|---------|
| `responsive_image.thumbs.enabled` | `true` | Register `/thumbs/…` + generate cache |
| `responsive_image.thumbs.widths` | `320,640,960,1280` | Allow-list only (no arbitrary sizes) |
| `responsive_image.thumbs.url_prefix` | `/thumbs` | Public URL prefix |
| `responsive_image.thumbs.quality` | `82` | JPEG/WebP quality |
| `responsive_image.thumbs.cache_dir` | `thumbs` | Under PathManager `public` |
| `responsive_image.srcset.enabled` | `true` | Rewrite `<img>` in TipTap HTML |
| `responsive_image.srcset.lazy` | `true` | Add `loading="lazy"` / `decoding="async"` |
| `responsive_image.srcset.default_sizes` | `(max-width: 768px) 100vw, 640px` | When no display width on `<img>` |
| `responsive_image.public_map` | `['/media/' => 'media']` | Public URL prefix → Flysystem storage |

## Twig

```twig
{{ image_tag(post.cover_image, {
  alt: post.title,
  class: 'img-fluid',
  sizes: '(max-width: 991px) 100vw, 540px',
}) }}
```

Options: `alt`, `class`, `sizes`, `width`, `height`, `lazy`, `eager`, `attrs`.

Only URLs under `responsive_image.public_map` (e.g. `/media/…`) get `srcset` thumbs; other srcs keep the original URL and still get `loading="lazy"` when enabled.

## App wiring

1. Require `php-concept/component-responsive-image`.
2. Enable PHP **GD** (`ext-gd`) in the runtime (sandbox Dockerfile installs it).
3. Register `ResponsiveImageComponent` in `config/components.php`.
4. Ensure `media` (or mapped) Flysystem adapter exists.
5. TipTap picks up `ImageHtmlRewriter` when the component is registered.

## Disable

```php
'responsive_image' => [
    'thumbs' => ['enabled' => false],
    'srcset' => ['enabled' => false],
],
```
