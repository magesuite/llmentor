<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Helper;

class StripHtmlTagsHelper
{
    public function execute(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        if (mb_check_encoding($text, 'UTF-8')) {
            $text = html_entity_decode($text, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        } else {
            $detectedEncoding = mb_detect_encoding($text, ['ISO-8859-1', 'Windows-1252'], true);
            if ($detectedEncoding) {
                $text = mb_convert_encoding($text, 'UTF-8', $detectedEncoding);
            } else {
                $text = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
            }
            $text = html_entity_decode($text, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        }
        $text = preg_replace('#<(style|script)[^>]*>.*?</\1>#si', '', $text);
        $text = preg_replace('#</?(?:p|div|li|h[1-6]|br)(?:\s[^>]*)?\s*/?>#i', ' ', $text);
        $text = strip_tags($text);
        $text = preg_replace('/[\s\x{00A0}]+/u', ' ', $text); // x{00A0} - hard space

        return trim($text);
    }
}
