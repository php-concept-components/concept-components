# View assets

Request-scoped HTML asset collector for Concept apps: register CSS / JS once, render in the layout.

## Installation

```bash
composer require php-concept/component-view-assets
```

Register the component:

```php
use Concept\Components\ViewAssets\ViewAssetsComponent;

return [
    'components' => [
        'list' => [
            ViewAssetsComponent::class,
        ],
    ],
];
```

Requires `ComponentsBrick` with `->withView()` so the Twig extension is merged.

Twig is optional at the Composer level (`suggest`); the sandbox already pulls it via the view brick.

## Twig API

| Register (no output) | Render |
|----------------------|--------|
| `asset_css(url, attrs?)` | `assets_css()` |
| `asset_js_head(url, attrs?)` | `assets_js_head()` |
| `asset_js_body(url, attrs?)` | `assets_js_body()` |

```twig
{# layout #}
<head>
  {% block head %}{% endblock %}
  {{ assets_css() }}
  {{ assets_js_head() }}
</head>
<body>
  {% block content %}{% endblock %}
  {% block scripts %}{% endblock %}
  {{ assets_js_body() }}
</body>
```

```twig
{# page that uses a field #}
{% block head %}
  {% do asset_css('/components/form-fields/bootstrap-icon.css') %}
  {% do asset_js_head('/components/form-fields/bootstrap-icon.js', {defer: true}) %}
{% endblock %}
```

Duplicate URLs are ignored (first registration wins).
