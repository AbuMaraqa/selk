<?php

namespace App\Migration\Woo;

/**
 * Comparison key for attribute and term names typed by hand in WooCommerce:
 * "ابيض" (local attribute value) and "أبيض" (global colour term) are the same colour,
 * as are "بني" and "بنّي". Only used to match names; the stored names keep their spelling.
 */
final class TermName
{
    public static function key(string $name): string
    {
        $name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $name = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $name); // tashkeel, superscript alef, tatweel
        $name = strtr($name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);

        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }
}
