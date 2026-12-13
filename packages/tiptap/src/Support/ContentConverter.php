<?php declare(strict_types=1);

namespace Concept\Components\TipTap\Support;

use Concept\Components\TipTap\Support\Extensions\FontSize;
use Tiptap\Editor;
use Tiptap\Extensions\Color;
use Tiptap\Extensions\FontFamily;
use Tiptap\Extensions\StarterKit;
use Tiptap\Extensions\TextAlign;
use Tiptap\Marks\Highlight;
use Tiptap\Marks\Link;
use Tiptap\Marks\TextStyle;
use Tiptap\Marks\Underline;
use Tiptap\Nodes\Image;
use Tiptap\Nodes\Table;
use Tiptap\Nodes\TableCell;
use Tiptap\Nodes\TableHeader;
use Tiptap\Nodes\TableRow;

/**
 * Thin wrapper around ueberdosis/tiptap-php for app/controllers/Twig.
 */
final class ContentConverter
{
    /**
     * @param object|null $imageRewriter Optional ImageHtmlRewriter (rewrite(string): string)
     */
    public function __construct(
        private readonly ?object $imageRewriter = null,
    ) {}

    private function editor(): Editor
    {
        return new Editor([
            'extensions' => [
                new StarterKit(),
                new Underline(),
                new Link([
                    'HTMLAttributes' => [
                        'rel' => 'noopener noreferrer',
                        'target' => '_blank',
                    ],
                ]),
                new Highlight(),
                new TextStyle(),
                new Color(),
                new FontFamily(),
                new FontSize(),
                new Image(),
                new Table(),
                new TableRow(),
                new TableHeader(),
                new TableCell(),
                new TextAlign([
                    'types' => ['heading', 'paragraph', 'image'],
                ]),
            ],
        ]);
    }

    /**
     * @param array<string, mixed>|string $document TipTap JSON (array or JSON string) or HTML
     */
    public function toHtml(array|string $document): string
    {
        $html = $this->editor()->setContent($document)->getHTML();

        return $this->applyImageRewrite($html);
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

    private function applyImageRewrite(string $html): string
    {
        if ($this->imageRewriter === null || !method_exists($this->imageRewriter, 'rewrite')) {
            return $html;
        }

        $rewritten = $this->imageRewriter->rewrite($html);

        return is_string($rewritten) ? $rewritten : $html;
    }
}
