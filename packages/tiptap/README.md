# Edit rich text with TipTap

MIT TipTap field for Concept admin forms: Twig partial, published CSS/JS (**self-contained esbuild bundle**, no CDN), and PHP helpers via `ueberdosis/tiptap-php`.

No TipTap Cloud / Pro — core editor only.

## Installation

```bash
composer require php-concept/component-tiptap
```

Register the component (and enable View on the Components brick):

```php
use Concept\Components\TipTap\TipTapComponent;

return [
    'components' => [
        'list' => [
            TipTapComponent::class,
            // …
        ],
    ],
];
```

```php
$stack->add(new ComponentsBrick())->builder()
    ->setClasses(…)
    ->withView()
    ->withHttp(); // if you already use HTTP
```

Publish assets:

```bash
composer console component:publish-assets
# → public/components/tiptap/tiptap-editor.{js,css}
```

## Configuration

Defaults live next to the component class (`tiptap.php`) via `configPaths()`.

| Key | Default | Meaning |
|-----|---------|---------|
| `tiptap.placeholder` | `Start writing…` | Empty-state hint |
| `tiptap.asset_base` | `/components/tiptap` | Public URL after publish |

Override in app `config/tiptap.php` or pass Twig vars into the partial.

Rebuild the browser bundle after TipTap upgrades:

```bash
cd packages/tiptap && npm install && npm run build
```

## Form field

```twig
{% include '@tiptap/field.twig' with {
  name: 'content',
  value: old.content|default(post.content|default('')),
  label: 'Content',
  error: errors.content|default(null)
} %}
```

The field syncs **HTML** into a hidden `<textarea name="…">` on each update (classic form POST).

Optional Twig overrides: `asset_base`, `placeholder`, `id`.

**Frontend-styled canvas** (recommended when admin theme ≠ site theme):

```twig
{% include '@tiptap/field.twig' with {
  name: 'body',
  canvas_class: 'blog-details',
  canvas_inner_class: 'article-content',
  prose_class: 'content',
  canvas_stylesheets: ['/assets/css/content-prose.css'],
} %}
```

Toolbar follows the admin theme; the canvas loads your public content CSS so WYSIWYG matches the site.

## Render on the frontend

```twig
{{ post.content|tiptap_html }}
{# or #}
{{ tiptap_html(post.content) }}
```

In PHP:

```php
use Concept\Components\TipTap\Support\ContentConverter;

$html = $converter->toHtml($content);
$json = $converter->toJson($html);
$clean = $converter->sanitize($html); // schema round-trip
```

## Notes

- Editable product scaffold: fork into the app if you need a custom toolbar.
- Bundled extensions: StarterKit (incl. **Link**, **Underline**) + **Highlight** + **Image** + **TextAlign** + **Table** (TableKit).
- Extend further in `assets-src/entry.js`, then `npm run build`.
- Prefer storing sanitized HTML (or JSON + HTML cache) — call `ContentConverter::sanitize()` before save if content is untrusted.
