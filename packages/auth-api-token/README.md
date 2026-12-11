# Authenticate API requests with Bearer tokens

Opaque tokens (SHA-256 at rest), Eloquent `users` / `api_tokens`, login helpers, and require/optional middleware for `Authorization: Bearer …`.

This is an **editable product scaffold** — the app owns HTTP routes and response shape. The package ships models, migrations, `TokenAuthService`, middleware, and `auth:user`.

## Installation

```bash
composer require php-concept/component-auth-api-token
```

Register the component:

```php
use Concept\Components\AuthApiToken\AuthApiTokenComponent;

return [
    'components' => [
        'list' => [
            AuthApiTokenComponent::class,
            // …
        ],
    ],
];
```

```php
$stack->add(new ComponentsBrick())->builder()
    ->setClasses(…)
    ->withDatabase()
    ->withConsole()
    ->withHttp();
```

```bash
composer console db:migrate
```

## Usage

| Piece | Role |
|-------|------|
| Migration | `users`, `api_tokens` (hashed token, optional expiry / last used) |
| `User`, `ApiToken` | Eloquent models |
| `TokenAuthService` | `attempt` / `issue` / `resolve` / `revoke` |
| `AuthenticateBearerMiddleware` | Require valid `Authorization: Bearer …` |
| `OptionalAuthenticateBearerMiddleware` | No header → anonymous; bad header → 401 |
| `LoginRequest` | Form request: `email`, `password`, optional `token_name` |
| `UserArgumentResolver` | Inject `User` from request attribute |
| `auth:user` | CLI create user |

Plaintext token is returned **only at issue time**; DB stores `token_hash`.

Request attributes after successful auth:

- `auth.user` → `User` (`AuthAttribute::USER`)
- `auth.token` → `ApiToken` (`AuthAttribute::TOKEN`)

## App wiring

Routes live in the **app** (component has no `routes()`):

```php
use Concept\Components\AuthApiToken\Middleware\AuthenticateBearerMiddleware;
use Concept\Components\AuthApiToken\Middleware\OptionalAuthenticateBearerMiddleware;

$router->group('/api', function ($router): void {
    $router->post('/auth/login', [AuthController::class, 'login']);
})->lazyMiddleware(OptionalAuthenticateBearerMiddleware::class);

$router->group('/api', function ($router): void {
    $router->get('/auth/me', [AuthController::class, 'me']);
    $router->post('/auth/logout', [AuthController::class, 'logout']);
})->lazyMiddleware(AuthenticateBearerMiddleware::class);
```

Controller sketch (app-owned):

```php
use Concept\Components\AuthApiToken\Models\User;
use Concept\Components\AuthApiToken\Requests\LoginRequest;
use Concept\Components\AuthApiToken\Services\TokenAuthService;
use Concept\Components\AuthApiToken\Support\AuthAttribute;

// login
$issued = $tokenAuth->attempt($email, $password, $tokenName);
// → { token, token_type: Bearer, user }

// me — User injected via UserArgumentResolver after bearer middleware
public function me(User $user) { … }

// logout
$token = $request->getAttribute(AuthAttribute::TOKEN);
$tokenAuth->revoke($token);
```

Map `UnauthorizedException` to JSON 401 in app middleware.

Optional: append `UserArgumentResolver` to HTTP argument resolvers so actions can type-hint `User`.

## Auth header

```http
Authorization: Bearer <plainTextToken>
```

## CLI

```bash
composer console auth:user user@example.com 'secret' 'API User'
```

## Notes

- Migration creates a **`users`** table. If the app already has its own users schema, adapt the migration / models before shipping — do not blindly run both.
- No component config / `configPaths()` yet; behaviour is code-driven.
- Passwords are hashed with `password_hash` on the `User` model mutator.
