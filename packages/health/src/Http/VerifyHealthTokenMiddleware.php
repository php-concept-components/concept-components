<?php declare(strict_types=1);

namespace Concept\Components\Health\Http;

use Concept\Components\Health\Support\HealthConfigKey;
use Concept\Extensions\Config\Contracts\ConfigInterface;
use Concept\Extensions\Http\Contracts\ResponseFactoryInterface;
use Concept\Extensions\Http\Protocol\HttpStatusCode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Protects /health JSON with ?token= (config: health.token). */
final class VerifyHealthTokenMiddleware implements MiddlewareInterface
{
    private const string QUERY_TOKEN = 'token';
    private const string ERR_NOT_CONFIGURED = 'Health token is not configured.';
    private const string ERR_UNAUTHORIZED = 'Unauthorized.';

    public function __construct(
        private readonly ConfigInterface $config,
        private readonly ResponseFactoryInterface $response,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $expected = $this->config->getString(HealthConfigKey::TOKEN, '');
        if ($expected === '') {
            return $this->response->json(
                ['error' => self::ERR_NOT_CONFIGURED],
                HttpStatusCode::SERVICE_UNAVAILABLE,
            );
        }

        $token = $request->getQueryParams()[self::QUERY_TOKEN] ?? null;
        if (!is_string($token) || $token === '' || !hash_equals($expected, $token)) {
            return $this->response->json(
                ['error' => self::ERR_UNAUTHORIZED],
                HttpStatusCode::UNAUTHORIZED,
            );
        }

        return $handler->handle($request);
    }
}
