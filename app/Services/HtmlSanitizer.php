<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'h2', 'h3', 'h4', 'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'blockquote', 'a',
    ];

    private const DROPPED_SUBTREE_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'form', 'input', 'button', 'textarea', 'select', 'template', 'noscript',
    ];

    public function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->loadHTML(
            '<?xml encoding="utf-8" ?><div data-sanitizer-root="1">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementsByTagName('div')->item(0);
        if (! $root instanceof DOMElement) {
            return null;
        }

        $this->cleanChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        $trimmed = trim($output);

        return $trimmed === '' ? null : $trimmed;
    }

    private function cleanChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE) {
                $parent->removeChild($node);

                continue;
            }

            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);
            if (in_array($tag, self::DROPPED_SUBTREE_TAGS, true)) {
                $parent->removeChild($node);

                continue;
            }

            $this->cleanChildren($node);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $this->unwrap($node);

                continue;
            }

            $this->cleanAttributes($node, $tag);
        }
    }

    private function cleanAttributes(DOMElement $element, string $tag): void
    {
        $safeHref = null;
        if ($tag === 'a' && $element->hasAttribute('href')) {
            $safeHref = $this->safeHref($element->getAttribute('href'));
        }

        $names = [];
        foreach ($element->attributes as $attribute) {
            $names[] = $attribute->nodeName;
        }
        foreach ($names as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a') {
            if ($safeHref === null) {
                $this->unwrap($element);

                return;
            }

            $element->setAttribute('href', $safeHref);
            if (preg_match('/\Ahttps?:\/\//i', $safeHref) === 1) {
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private function safeHref(string $raw): ?string
    {
        $href = trim($raw);
        if ($href === '' || preg_match('/[\x00-\x1F\x7F]/', $href) === 1) {
            return null;
        }
        if (str_starts_with($href, '/')) {
            return str_starts_with($href, '//') ? null : $href;
        }
        if (preg_match('/\Ahttps?:\/\/[^\s]+\z/i', $href) === 1) {
            return $href;
        }
        if (preg_match('/\Amailto:[^\s@]+@[^\s@]+\z/i', $href) === 1) {
            return $href;
        }

        return null;
    }

    private function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if (! $parent) {
            return;
        }
        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }
        $parent->removeChild($element);
    }
}
