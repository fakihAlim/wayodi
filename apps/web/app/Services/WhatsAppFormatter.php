<?php

namespace App\Services;

class WhatsAppFormatter
{
    /**
     * Render WhatsApp text formatting (*bold*, _italic_, ~strike~, `code`, ```block```, URLs)
     * into XSS-safe HTML. All raw input is escaped with e() before any tag is introduced.
     */
    public static function toHtml(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $safe = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $placeholders = [];
        $stash = static function (string $html) use (&$placeholders): string {
            $token = "\x00WAFMT_" . count($placeholders) . "\x00";
            $placeholders[$token] = $html;

            return $token;
        };

        // 1. Protect fenced monospace blocks ```...```
        $safe = preg_replace_callback(
            '/```([\s\S]+?)```/u',
            static fn (array $m): string => $stash('<pre class="wa-pre"><code>' . $m[1] . '</code></pre>'),
            $safe,
        ) ?? $safe;

        // 2. Protect inline monospace `...`
        $safe = preg_replace_callback(
            '/`([^\n`]+?)`/u',
            static fn (array $m): string => $stash('<code class="wa-code">' . $m[1] . '</code>'),
            $safe,
        ) ?? $safe;

        // 3. Protect and auto-link http(s) URLs so underscores/asterisks inside URLs aren't altered
        $safe = preg_replace_callback(
            '~https?://[^\s<>"\']+~iu',
            static function (array $m) use ($stash): string {
                $url = $m[0];
                $trailing = '';
                while ($url !== '' && preg_match('/[.,;:!?)]$/', $url) === 1) {
                    $trailing = substr($url, -1) . $trailing;
                    $url = substr($url, 0, -1);
                }
                if ($url === '') {
                    return $m[0];
                }

                return $stash('<a href="' . $url . '" target="_blank" rel="noopener noreferrer" class="wa-link">' . $url . '</a>') . $trailing;
            },
            $safe,
        ) ?? $safe;

        // 4. WhatsApp inline formatting: *bold*, _italic_, ~strikethrough~
        $safe = preg_replace(
            '/(?<![\p{L}\p{N}*])\*([^\s*](?:[^\n*]*[^\s*])?)\*(?![\p{L}\p{N}*])/u',
            '<strong>$1</strong>',
            $safe,
        ) ?? $safe;

        $safe = preg_replace(
            '/(?<![\p{L}\p{N}_])_([^\s_](?:[^\n_]*[^\s_])?)_(?![\p{L}\p{N}_])/u',
            '<em>$1</em>',
            $safe,
        ) ?? $safe;

        $safe = preg_replace(
            '/(?<![\p{L}\p{N}~])~([^\s~](?:[^\n~]*[^\s~])?)~(?![\p{L}\p{N}~])/u',
            '<del>$1</del>',
            $safe,
        ) ?? $safe;

        return $placeholders !== [] ? strtr($safe, $placeholders) : $safe;
    }
}
