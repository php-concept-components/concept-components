<?php declare(strict_types=1);

namespace Concept\Components\ViewAssets\Support;

use Concept\Core\Http\Contracts\RequestContextInterface;
use Psr\Http\Message\ServerRequestInterface;
use WeakMap;

/**
 * One AssetBag per current HTTP request (WeakMap). Safe for long-running workers.
 */
final class AssetBagRegistry
{
    /** @var WeakMap<ServerRequestInterface, AssetBag> */
    private WeakMap $bags;

    private ?AssetBag $fallback = null;

    public function __construct(
        private readonly RequestContextInterface $requestContext,
    ) {
        /** @var WeakMap<ServerRequestInterface, AssetBag> $map */
        $map = new WeakMap();
        $this->bags = $map;
    }

    public function current(): AssetBag
    {
        $request = $this->requestContext->current();
        if ($request === null) {
            return $this->fallback ??= new AssetBag();
        }

        if (!isset($this->bags[$request])) {
            $this->bags[$request] = new AssetBag();
        }

        return $this->bags[$request];
    }
}
