<?php

namespace App\Services;

class MessageTemplateRenderer
{
    /**
     * Render message template with variable placeholders ({nama}, {name}, etc.)
     * and random spintax resolution ({Halo|Hai|Selamat pagi}).
     *
     * @param array<string, mixed> $variables
     */
    public function render(string $template, array $variables = []): string
    {
        $text = $template;

        foreach ($variables as $key => $value) {
            if ($value === null || is_array($value) || is_object($value)) {
                continue;
            }

            $placeholder = '{' . trim((string) $key) . '}';
            $text = str_ireplace($placeholder, (string) $value, $text);
        }

        // Resolve spintax innermost-first to support nested options.
        $pattern = '/\{([^{}]+)\}/';
        $iterations = 0;

        while ($iterations < 10 && preg_match($pattern, $text) === 1) {
            $replaced = preg_replace_callback($pattern, static function (array $matches): string {
                $content = $matches[1];
                if (! str_contains($content, '|')) {
                    return $matches[0];
                }

                $options = explode('|', $content);

                return $options[array_rand($options)];
            }, $text);

            if ($replaced === null || $replaced === $text) {
                break;
            }

            $text = $replaced;
            $iterations++;
        }

        return $text;
    }
}
