<?php declare(strict_types=1);

namespace Concept\Components\TipTap\Support;

use Tiptap\Editor;

/**
 * Thin wrapper around ueberdosis/tiptap-php for app/controllers/Twig.
 */
final class ContentConverter
{
    /**
     * @param array<string, mixed>|string $document TipTap JSON (array or JSON string) or HTML
     */
    public function toHtml(array|string $document): string
    {
        return (new Editor())->setContent($document)->getHTML();
    }

    /**
     * @param array<string, mixed>|string $document
     */
    public function toJson(array|string $document): string
    {
        return (new Editor())->setContent($document)->getJSON();
    }

    /**
     * @param array<string, mixed>|string $document
     * @return array<string, mixed>
     */
    public function toDocument(array|string $document): array
    {
        /** @var array<string, mixed> $doc */
        $doc = (new Editor())->setContent($document)->getDocument();

        return $doc;
    }

    /**
     * Round-trip through the TipTap schema (drops unknown nodes/marks).
     *
     * @param array<string, mixed>|string $document
     * @return array<string, mixed>|string HTML string when input was HTML; document/JSON otherwise
     */
    public function sanitize(array|string $document): array|string
    {
        /** @var array<string, mixed>|string $clean */
        $clean = (new Editor())->sanitize($document);

        return $clean;
    }
}
