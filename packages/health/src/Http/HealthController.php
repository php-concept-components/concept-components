<?php declare(strict_types=1);

namespace Concept\Components\Health\Http;

use Concept\Components\Health\Support\HealthConfigKey;
use Concept\Components\Health\Support\HealthRunner;
use Concept\Extensions\Config\Contracts\ConfigInterface;
use Concept\Extensions\Http\Contracts\ResponseFactoryInterface;
use Concept\Extensions\Http\Protocol\HttpStatusCode;
use Psr\Http\Message\ResponseInterface;

/** Public health endpoints: liveness + token-protected JSON report. */
final class HealthController
{
    private const string LIVE_STATUS = 'ok';

    public function __construct(
        private readonly ResponseFactoryInterface $response,
        private readonly HealthRunner $runner,
        private readonly ConfigInterface $config,
    ) {}

    public function live(): ResponseInterface
    {
        return $this->response->json(
            ['status' => self::LIVE_STATUS],
            HttpStatusCode::OK,
        );
    }

    public function index(): ResponseInterface
    {
        $strict = $this->config->getBool(HealthConfigKey::STRICT, false);
        $payload = $this->runner->run()->toArray($strict);

        return $this->response->json(
            $payload,
            $payload['passed'] ? HttpStatusCode::OK : HttpStatusCode::SERVICE_UNAVAILABLE,
        );
    }
}
