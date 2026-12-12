<?php declare(strict_types=1);

namespace Concept\Components\Finder\Support;

use Laminas\Diactoros\ResponseFactory as DiactorosResponseFactory;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\Diactoros\StreamFactory;
use Laminas\Diactoros\UploadedFileFactory;
use Psr\Http\Message\ResponseInterface as PsrResponseInterface;
use Psr\Http\Message\ServerRequestInterface as PsrServerRequestInterface;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

/**
 * Converts between Concept PSR-7 and VueFinder Symfony HttpFoundation.
 *
 * VueFinder RemoteDriver sends fields like `path` in the JSON body, while
 * ozdemir/vuefinder-php often reads them via Request::get() (attributes/query/request).
 *
 * Scalars are copied into the **query** bag (not request). Putting them into the
 * request bag makes Symfony getPayload() return only that bag and drop JSON arrays
 * such as `sources` / `items` (breaks copy/move/delete).
 */
final class PsrSymfonyBridge
{
    private readonly HttpFoundationFactory $toSymfony;
    private readonly PsrHttpFactory $toPsr;

    public function __construct()
    {
        $this->toSymfony = new HttpFoundationFactory();
        $this->toPsr = new PsrHttpFactory(
            new ServerRequestFactory(),
            new StreamFactory(),
            new UploadedFileFactory(),
            new DiactorosResponseFactory(),
        );
    }

    public function toSymfonyRequest(PsrServerRequestInterface $request): SymfonyRequest
    {
        $symfony = $this->toSymfony->createRequest($request);
        $this->hydrateJsonScalarsIntoRequestBag($symfony);

        return $symfony;
    }

    public function toPsrResponse(SymfonyResponse $response): PsrResponseInterface
    {
        $psrResponse = $this->toPsr->createResponse($response);
        assert($psrResponse instanceof PsrResponseInterface);

        return $psrResponse;
    }

    private function hydrateJsonScalarsIntoRequestBag(SymfonyRequest $request): void
    {
        $contentType = (string) $request->headers->get('Content-Type', '');
        if (!str_contains(strtolower($contentType), 'json')) {
            return;
        }

        try {
            $payload = $request->getPayload()->all();
        } catch (JsonException|Throwable) {
            return;
        }

        foreach ($payload as $key => $value) {
            if (!is_string($key) || is_array($value)) {
                continue;
            }
            if ($request->query->has($key) || $request->request->has($key)) {
                continue;
            }
            $request->query->set($key, $value);
        }
    }
}
