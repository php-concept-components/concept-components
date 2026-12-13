<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Http;

use Concept\Components\ResponsiveImage\Support\ThumbService;
use Concept\Extensions\Http\Contracts\ResponseFactoryInterface;
use Concept\Extensions\Http\Protocol\HttpStatusCode;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

final class ThumbController
{
    public function __construct(
        private readonly ThumbService $thumbs,
        private readonly ResponseFactoryInterface $response,
    ) {}

    public function show(string $width, string $storage, string $path): ResponseInterface
    {
        try {
            if (!$this->thumbs->enabled()) {
                return $this->plain(HttpStatusCode::NOT_FOUND, 'Thumbs disabled.');
            }

            $result = $this->thumbs->ensure((int) $width, $storage, rawurldecode($path));

            $response = $this->response->createResponse(HttpStatusCode::OK);
            $response->getBody()->write($result['bytes']);

            return $response
                ->withHeader('Content-Type', $result['mime'])
                ->withHeader('Content-Length', (string) strlen($result['bytes']))
                ->withHeader('Cache-Control', 'public, max-age=31536000, immutable');
        } catch (InvalidArgumentException $e) {
            return $this->plain(HttpStatusCode::NOT_FOUND, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->plain(HttpStatusCode::SERVICE_UNAVAILABLE, $e->getMessage());
        } catch (Throwable) {
            return $this->plain(HttpStatusCode::INTERNAL_SERVER_ERROR, 'Thumb generation failed.');
        }
    }

    private function plain(int $status, string $message): ResponseInterface
    {
        $response = $this->response->createResponse($status);
        $response->getBody()->write($message);

        return $response->withHeader('Content-Type', 'text/plain; charset=UTF-8');
    }
}
