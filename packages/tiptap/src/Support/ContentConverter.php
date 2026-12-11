<?php declare(strict_types=1);

namespace Concept\Components\TipTap\Support;

use Tiptap\Editor;
use Tiptap\Extensions\StarterKit;
use Tiptap\Extensions\TextAlign;
use Tiptap\Nodes\Image;

/**
 * Thin wrapper around ueberdosis/tiptap-php for app/controllers/Twig.
 */
final class ContentConverter
{
    private function editor(): Editor
    {
        return new Editor([
            'extensions' => [
                new StarterKit(),
                new Image(),
                new TextAlign([
                    'types' => ['heading', 'paragraph'],
                ]),
            ],
        ]);
    }

    /**
     * @param array<string, mixed>|string $document TipTap JSON (array or JSON string) or HTML
     */
    public function toHtml(array|string $document): string
    {
        return $this->editor()->setContent($document)->getHTML();
    }

    /**
     * @param array<string, mixed>|string $document
     */
    public function toJson(array|string $document): string
    {
        return $this->editor()->setContent($document)->getJSON();
    }

    /**
     * @param array<string, mixed>|string $document
     * @return array<string, mixed>
     */
    public function toDocument(array|string $document): array
    {
        /** @var array<string, mixed> $doc */
        $doc = $this->editor()->setContent($document)->getDocument();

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
        $clean = $this->editor()->sanitize($document);

        return $clean;
    }
}
