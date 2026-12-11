# Edit rich text with TipTap

MIT TipTap field for Concept admin forms: Twig partial, published CSS/JS (CDN ESM), and PHP helpers via `ueberdosis/tiptap-php`.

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
| `tiptap.cdn_version` | `3.35.2` | jsDelivr `@tiptap/core` + `starter-kit` |
| `tiptap.placeholder` | `Start writing…` | Empty-state hint |
| `tiptap.asset_base` | `/components/tiptap` | Public URL after publish |

Override in app `config/tiptap.php` or pass Twig vars into the partial.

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

Optional Twig overrides: `cdn_version`, `asset_base`, `placeholder`, `id`.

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
- StarterKit only (bold/italic/lists/headings/code/blockquote). Extend JS when you need more.
- Prefer storing sanitized HTML (or JSON + HTML cache) — call `ContentConverter::sanitize()` before save if content is untrusted.
