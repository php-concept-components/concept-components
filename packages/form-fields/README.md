# Form fields

Reusable admin form field partials for Concept apps.

## Fields

| Partial | Value stored | Notes |
|---------|--------------|--------|
| `@form-fields/bootstrap-icon.twig` | Bootstrap Icons **name** only (`tag`, `alarm-fill`) | Searchable picker; app must load Bootstrap Icons CSS |
| `@form-fields/color.twig` | `#rrggbb` or empty | Native color picker + hex text |
| `@form-fields/color-palette.twig` | palette **key** or empty | Swatches from `swatches` map (`bg`/`fg`) |

## Installation

```bash
composer require php-concept/component-form-fields
```

Register the component:

```php
use Concept\Components\FormFields\FormFieldsComponent;

return [
    'components' => [
        'list' => [
            FormFieldsComponent::class,
        ],
    ],
];
```

Publish assets (or rely on your stack’s component asset publish):

- `/components/form-fields/bootstrap-icon.js`
- `/components/form-fields/bootstrap-icon.css`
- `/components/form-fields/color.css` / `color.js`
- `/components/form-fields/color-palette.css`

## Bootstrap icon field

Requires `php-concept/component-view-assets`. The field registers its CSS/JS via
`asset_css` / `asset_js_head` (deduped). Layout must capture content before
rendering `assets_css()` / `assets_js_head()`.

```twig
{% include '@form-fields/bootstrap-icon.twig' with {
  name: 'icon',
  label: 'Icon',
  value: old.icon|default(tag ? tag.icon : ''),
  error: errors.icon is defined and errors.icon,
  icons_json: '/vendor/bootstrap-icons/bootstrap-icons.json',
} %}
```

Stored value is the icon **name** (no `bi-` / `bi ` prefix). Render with:

```html
<i class="bi bi-{{ name }}"></i>
```

## Color palette field

Stores a **palette key** (not hex). Pass `swatches` as `key => { bg, fg }`:

```twig
{% include '@form-fields/color-palette.twig' with {
  name: 'color',
  label: 'Color',
  value: old.color|default(tag ? tag.color : ''),
  swatches: config('tags.palette', {}),
} %}
```

Resolve `{ bg, fg }` in the app (e.g. Twig `tag_swatch(key)` or `config('tags.palette')[key]`).
