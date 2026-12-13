# TipTap rich text editor

MIT TipTap field for Concept admin forms: Twig partial, published CSS/JS (**self-contained esbuild bundle**, no CDN), and PHP helpers via `ueberdosis/tiptap-php`.

No TipTap Cloud / Pro — open-source editor only.

## What you get

- Admin form field with SVG toolbar (two rows; sticky float inside the canvas)
- Toolbar follows AdminLTE / Bootstrap `data-bs-theme` (light/dark)
- Canvas is isolated from the admin theme — load your **frontend content CSS** so WYSIWYG matches the site
- HTML synced into a hidden `<textarea>` for classic form POST
- Toolbar **HTML source** toggle (raw HTML ↔ visual; schema strips unknown tags on return)
- Twig filter/function `tiptap_html` + `ContentConverter` for sanitize / HTML / JSON

### Bundled extensions

| Area | Extensions |
|------|------------|
| Base | **StarterKit** (bold, italic, strike, link, underline, headings, lists, blockquote, HR, undo/redo) — default code block **disabled** |
| Text style | **TextStyleKit**: color, font family, font size |
| Marks / media | **Highlight**, **Image** (URL, corner resize, alt/title dialog, aspect lock), **TextAlign** |
| Code | **CodeBlockLowlight** + `lowlight` (common languages; language select in toolbar) |
| Tables | **TableKit** (resizable): insert / add-delete row-column / delete table |

## Installation

```bash
composer require php-concept/component-tiptap
```

Register the component and enable View on the Components brick:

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

Rebuild the browser bundle after TipTap / toolbar changes:

```bash
cd packages/tiptap && npm install && npm run build
composer console component:publish-assets
```

## Form field

Minimal:

```twig
{% include '@tiptap/field.twig' with {
  name: 'body',
  value: old.body|default(post.body|default('')),
  label: 'Body',
  error: errors.body|default(null)
} %}
```

### Twig variables

| Variable | Required | Meaning |
|----------|----------|---------|
| `name` | yes | Form field name (hidden textarea) |
| `value` | no | Initial HTML |
| `label` | no | Label above the field |
| `error` | no | Invalid state |
| `id` | no | Base id for surface / textarea |
| `placeholder` | no | Empty editor hint |
| `asset_base` | no | Override published asset URL |
| `canvas_class` | no | Classes on canvas wrapper (match frontend) |
| `canvas_inner_class` | no | Inner wrapper (e.g. `article-content`) |
| `prose_class` | no | Class on ProseMirror root (e.g. `content`) |
| `canvas_stylesheets` | no | List of CSS URLs for frontend look |
| `finder_api` | no | When set, Link/Image can use Finder (`ConceptFinder.pick`) |
| `finder_asset_base` | no | Finder assets URL (default `/components/finder`) |
| `finder_csrf` / `finder_locale` / `finder_theme` | no | Passed into the picker |
| `finder_initial_path` | no | Default `media://` |
| `finder_mime` | no | MIME prefixes for Insert image, default `image/` |

With `finder_api`: **Link** opens a dialog (external URL or **From files** → any public file); **Insert image** picks images then asks for **alt/title**. Edit via toolbar or double-click. Without Finder, Link/Image fall back to `prompt`.

Load Finder assets automatically when `finder_api` is set (script order: finder → tiptap).

### Frontend-styled canvas (recommended)

When the admin is dark and the site is light (or typography differs), point the canvas at the same prose CSS / wrappers as the public page:

```twig
{% include '@tiptap/field.twig' with {
  name: 'body',
  value: old.body|default(post.body|default('')),
  label: 'Body',
  error: errors.body|default(null),
  canvas_class: 'blog-details',
  canvas_inner_class: 'article-content',
  prose_class: 'content',
  canvas_stylesheets: [
    'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Jost:wght@400;600;700&display=swap',
    '/assets/css/content-prose.css',
  ],
} %}
```

- Toolbar: admin theme, floating sticky bar inside the scrollable canvas
- Canvas: your site tokens/fonts/prose — what you see is closer to what readers get
- Prefer a **shared** content stylesheet (used by both the public article and `canvas_stylesheets`) so styles stay in sync

## Render on the frontend

Wrap output in the same structure/classes as the canvas, and include the same prose CSS:

```twig
<div class="blog-details">
  <div class="article-content">
    <div class="content">
      {{ post.body|tiptap_html }}
    </div>
  </div>
</div>
```

```twig
{{ post.body|tiptap_html }}
{# or #}
{{ tiptap_html(post.body) }}
```

In PHP:

```php
use Concept\Components\TipTap\Support\ContentConverter;

$html = $converter->toHtml($content);
$json = $converter->toJson($html);
$clean = $converter->sanitize($html); // schema round-trip
```

Call `sanitize()` before save if content is untrusted. PHP schema mirrors the editor marks/nodes used for round-trips (including TextStyle color / font family / font size).

## Customize

| Goal | Where |
|------|--------|
| Toolbar / commands | `src/Views/field.twig`, `assets-src/entry.js` |
| Editor chrome CSS | `src/Assets/tiptap-editor.css` |
| PHP HTML schema | `src/Support/ContentConverter.php` (+ `Support/Extensions` if needed) |
| TipTap packages | `package.json` → `npm install` → `npm run build` |

After JS/CSS changes: build, then `component:publish-assets`.

## Notes

- Editable product scaffold: fork into the app if you need a deeply custom editor.
- Default text color is **not** written into HTML — only explicit Color / FontFamily / FontSize from the toolbar.
- Stored HTML for code blocks keeps `language-*`; syntax colors in the admin are editor decorations (lowlight), not necessarily re-applied on the public site unless you add highlight CSS/JS there.
