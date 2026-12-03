<?php

namespace App\Migration\Woo;

use DOMDocument;
use DOMText;
use DOMXPath;

/**
 * One TranslatePress dictionary (wp_trp_dictionary_{default}_{language}): original string => translation.
 * TranslatePress stores page text node by node, so HTML is translated per text node and only accepted
 * when every visible text node has a translation (a half-translated description is worse than the fallback).
 */
final class TranslatePressDictionary
{
    /** @var array<string, string> normalized original => translation */
    private array $map = [];

    /** @param iterable<string, string> $entries original => translated */
    public function __construct(iterable $entries = [])
    {
        foreach ($entries as $original => $translated) {
            $key = self::key((string) $original);
            $value = trim(html_entity_decode((string) $translated, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($key !== '' && $value !== '') {
                $this->map[$key] = $value;
            }
        }
    }

    public function count(): int
    {
        return count($this->map);
    }

    public function text(?string $original): ?string
    {
        return $original === null ? null : ($this->map[self::key($original)] ?? null);
    }

    public function html(?string $html): ?string
    {
        if ($html === null || trim($html) === '' || $this->map === []) {
            return null;
        }

        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="trp-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $doc->getElementById('trp-root');
        if ($root === null) {
            return null;
        }

        $translated = 0;
        foreach ((new DOMXPath($doc))->query('.//text()', $root) ?: [] as $node) {
            if (! $node instanceof DOMText || trim($node->data) === '') {
                continue;
            }
            $value = $this->text($node->data);
            if ($value === null) {
                return null;
            }
            $node->data = $value;
            $translated++;
        }

        if ($translated === 0) {
            return null;
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function key(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}
