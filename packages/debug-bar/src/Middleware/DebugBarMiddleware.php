<?php declare(strict_types=1);

namespace Concept\Components\DebugBar\Middleware;

use Concept\Extensions\Config\Contracts\ConfigInterface;
use Concept\Extensions\Http\Protocol\HttpHeader;
use Concept\Extensions\Http\Protocol\HttpValue;
use DebugBar\JavascriptRenderer;
use Laminas\Diactoros\StreamFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class DebugBarMiddleware implements MiddlewareInterface
{
    private const string CONTENT_LENGTH = 'Content-Length';
    private const string HEAD_OPEN_PATTERN = '/<head\b[^>]*>/i';
    private const string BODY_CLOSE_PATTERN = '/<\/body>/i';

    public function __construct(
        private readonly ConfigInterface $config,
        private readonly JavascriptRenderer $debugBarRenderer,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->config->getBool('app.debug', false)) {
            return $handler->handle($request);
        }

        $response = $handler->handle($request);

        if (!$this->isHtmlResponse($response)) {
            return $response;
        }

        return $this->injectDebugBar($response);
    }

    private function isHtmlResponse(ResponseInterface $response): bool
    {
        return str_contains($response->getHeaderLine(HttpHeader::CONTENT_TYPE), HttpValue::HTML);
    }

    private function injectDebugBar(ResponseInterface $response): ResponseInterface
    {
        $content = (string) $response->getBody();
        if (preg_match_all(self::BODY_CLOSE_PATTERN, $content, $matches, PREG_OFFSET_CAPTURE) === 0) {
            return $response;
        }

        /** @var list<array{0: string, 1: int}> $bodyMatches */
        $bodyMatches = $matches[0];
        $lastBody = end($bodyMatches);
        if ($lastBody === false) {
            return $response;
        }

        $head = $this->debugBarRenderer->renderHead();
        $body = $this->debugBarRenderer->render();
        $content = substr_replace($content, $body . $lastBody[0], $lastBody[1], strlen($lastBody[0]));

        $replaced = preg_replace(self::HEAD_OPEN_PATTERN, '$0' . $head, $content, 1);
        if (is_string($replaced)) {
            $content = $replaced;
        }

        $factory = new StreamFactory();

        return $response
            ->withoutHeader(self::CONTENT_LENGTH)
            ->withBody($factory->createStream($content));
    }
}
