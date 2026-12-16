<?php declare(strict_types=1);

namespace Concept\Components\ViewAssets\Support;

final class AssetHtmlRenderer
{
    private const string ENCODING = 'UTF-8';
    private const string EOL = "\n";
    private const string ATTR_HREF = 'href';
    private const string ATTR_SRC = 'src';
    private const string ATTR_REL = 'rel';
    private const string STYLESHEET = 'stylesheet';
    private const string LINK_TAG = '<link ' . self::ATTR_HREF . '="%s"%s>';
    private const string SCRIPT_TAG = '<script ' . self::ATTR_SRC . '="%s"%s></script>';
    private const string ATTRIBUTE = ' %s="%s"';

    public function css(AssetBag $bag): string
    {
        $html = [];
        foreach ($bag->css() as $item) {
            $attrs = $item->attributes;
            if (!array_key_exists(self::ATTR_REL, $attrs)) {
                $attrs = [self::ATTR_REL => self::STYLESHEET] + $attrs;
            }
            $html[] = sprintf(self::LINK_TAG, $this->escape($item->url), $this->renderAttributes($attrs));
        }

        return $html === [] ? '' : implode(self::EOL, $html) . self::EOL;
    }

    public function jsHead(AssetBag $bag): string
    {
        return $this->scripts($bag->jsHead());
    }

    public function jsBody(AssetBag $bag): string
    {
        return $this->scripts($bag->jsBody());
    }

    /** @param list<AssetItem> $items */
    private function scripts(array $items): string
    {
        $html = [];
        foreach ($items as $item) {
            $html[] = sprintf(self::SCRIPT_TAG, $this->escape($item->url), $this->renderAttributes($item->attributes));
        }

        return $html === [] ? '' : implode(self::EOL, $html) . self::EOL;
    }

    /**
     * @param array<string, scalar|null> $attributes
     */
    private function renderAttributes(array $attributes): string
    {
        $parts = [];
        foreach ($attributes as $name => $value) {
            if ($name === '' || $name === self::ATTR_HREF || $name === self::ATTR_SRC) {
                continue;
            }
            if ($value === null || $value === false) {
                continue;
            }
            if ($value === true) {
                $parts[] = ' ' . $name;
                continue;
            }

            $parts[] = sprintf(self::ATTRIBUTE, $name, $this->escape((string) $value));
        }

        return implode('', $parts);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, self::ENCODING);
    }
}
