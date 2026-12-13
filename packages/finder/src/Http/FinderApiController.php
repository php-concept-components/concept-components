<?php declare(strict_types=1);

namespace Concept\Components\Finder\Http;

use Concept\Components\Finder\Support\FilenameNormalizer;
use Concept\Components\Finder\Support\PsrSymfonyBridge;
use Concept\Components\Finder\Support\UploadPolicy;
use Concept\Extensions\FilesystemFlysystem\FilesystemRegistry;
use InvalidArgumentException;
use Laminas\Diactoros\Response\JsonResponse;
use League\Flysystem\FilesystemOperator;
use Ozdemir\VueFinder\Actions\VueFinderActionFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Throwable;

/** VueFinder REST API — one method per action name used by RemoteDriver. */
final class FinderApiController
{
    public function __construct(
        private readonly VueFinderActionFactory $actions,
        private readonly PsrSymfonyBridge $bridge,
        private readonly UploadPolicy $uploadPolicy,
        private readonly FilenameNormalizer $filenameNormalizer,
        private readonly FilesystemRegistry $filesystems,
        private readonly bool $normalizeFilenames,
    ) {}

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'index');
    }

    public function search(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'search');
    }

    public function download(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'download');
    }

    public function preview(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'preview');
    }

    public function upload(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'upload', function (SymfonyRequest $symfonyRequest): void {
            $file = $symfonyRequest->files->get('file');
            if (!$file instanceof UploadedFile) {
                throw new InvalidArgumentException('No file uploaded.');
            }
            $this->uploadPolicy->assertUploadedFile($file);
            $this->normalizeRequestBasename($symfonyRequest);
        });
    }

    public function delete(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'delete');
    }

    public function rename(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'rename', function (SymfonyRequest $symfonyRequest): void {
            $this->normalizeRequestBasename($symfonyRequest);
        });
    }

    public function move(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'move');
    }

    public function copy(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'copy');
    }

    public function createFolder(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'create-folder', function (SymfonyRequest $symfonyRequest): void {
            $this->normalizeRequestBasename($symfonyRequest);
        });
    }

    public function createFile(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'create-file', function (SymfonyRequest $symfonyRequest): void {
            $this->normalizeRequestBasename($symfonyRequest);
        });
    }

    public function archive(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'archive');
    }

    public function unarchive(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'unarchive');
    }

    public function save(ServerRequestInterface $request): ResponseInterface
    {
        return $this->run($request, 'save', function (SymfonyRequest $symfonyRequest): void {
            $content = $symfonyRequest->getPayload()->get('content');
            if (!is_string($content)) {
                throw new InvalidArgumentException('No content to save.');
            }
            $path = $symfonyRequest->get('path');
            $this->uploadPolicy->assertBinaryContent(
                $content,
                is_string($path) ? $path : null,
            );
        });
    }

    /**
     * @param (callable(SymfonyRequest): void)|null $before
     */
    private function run(ServerRequestInterface $request, string $action, ?callable $before = null): ResponseInterface
    {
        try {
            $symfonyRequest = $this->bridge->toSymfonyRequest($request);
            if ($before !== null) {
                $before($symfonyRequest);
            }
            $symfonyResponse = $this->actions
                ->setRequest($symfonyRequest)
                ->create($action)
                ->execute();

            return $this->bridge->toPsrResponse($symfonyResponse);
        } catch (Throwable $e) {
            return new JsonResponse(['message' => $e->getMessage()], 400);
        }
    }

    private function normalizeRequestBasename(SymfonyRequest $request): void
    {
        if (!$this->normalizeFilenames) {
            return;
        }

        $payload = $request->getPayload()->all();
        $name = $payload['name'] ?? null;
        if (!is_string($name) || $name === '') {
            return;
        }

        $directory = $request->get('path');
        $directory = is_string($directory) ? $directory : '';
        $ignoreRelative = $this->relativeFromStoragePath(
            is_string($payload['item'] ?? null) ? $payload['item'] : null,
        );

        $normalized = $this->filenameNormalizer->unique(
            $name,
            function (string $candidate) use ($directory, $ignoreRelative): bool {
                return $this->basenameExists($directory, $candidate, $ignoreRelative);
            },
        );

        $payload['name'] = $normalized;
        $request->request->replace($payload);
    }

    private function basenameExists(string $storagePath, string $basename, ?string $ignoreRelative = null): bool
    {
        if (!preg_match('#^([^:]+)://(.*)$#', $storagePath, $matches)) {
            return false;
        }

        $storage = $matches[1];
        $dir = trim($matches[2], '/');
        if (!$this->filesystems->has($storage)) {
            return false;
        }

        $relative = $dir === '' ? $basename : $dir . '/' . $basename;
        if ($ignoreRelative !== null && $relative === $ignoreRelative) {
            return false;
        }

        return $this->operator($storage)->fileExists($relative)
            || $this->operator($storage)->directoryExists($relative);
    }

    private function relativeFromStoragePath(?string $storagePath): ?string
    {
        if ($storagePath === null || $storagePath === '') {
            return null;
        }
        if (!preg_match('#^[^:]+://(.*)$#', $storagePath, $matches)) {
            return null;
        }
        $relative = trim($matches[1], '/');

        return $relative === '' ? null : $relative;
    }

    private function operator(string $storage): FilesystemOperator
    {
        return $this->filesystems->get($storage);
    }
}
