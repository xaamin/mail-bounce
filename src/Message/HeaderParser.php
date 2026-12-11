<?php

namespace Xaamin\MailBounce\Message;

/**
 * Parses "Name: value" blocks (message headers, MIME part headers and DSN
 * fields) into an array keyed by normalized name ("Content-type").
 *
 * @internal
 */
final class HeaderParser
{
    /**
     * Normalizes a header name the way keys are stored ("X-failed-recipients").
     */
    public static function key(string $name): string
    {
        return ucfirst(strtolower($name));
    }

    /**
     * @param string|list<string> $content
     * @return array<string, mixed>
     */
    public static function parse(string|array $content): array
    {
        $headers = ['Received' => ''];

        foreach (self::unfold(is_array($content) ? $content : explode("\r\n", $content)) as $line) {
            if (! preg_match('/^([^\s.]*):\s*(.*)\s*/', $line, $match)) {
                continue;
            }

            $entity = self::key($match[1]);
            $value = trim(self::decode($match[2]));

            if (empty($headers[$entity])) {
                $headers[$entity] = $value;
            } elseif ($headers['Received'] && $entity && $value && $value !== $headers[$entity]) {
                // Repeated headers (Received, ...) are piled up with pipes
                $headers[$entity] .= '|' . $value;
            }
        }

        $headers['Received'] = explode('|', $headers['Received']);
        $headers['Subject'] = $headers['Subject'] ?? '';

        return $headers;
    }

    /**
     * Joins folded lines (RFC 5322 2.2.3) with the line they continue.
     *
     * @param list<string> $lines
     * @return list<string>
     */
    private static function unfold(array $lines): array
    {
        $unfolded = [];

        foreach ($lines as $line) {
            if ($unfolded !== [] && preg_match('/^[ \t]+\S/', $line)) {
                $last = array_key_last($unfolded);
                $glue = str_ends_with($unfolded[$last], '?=') && str_starts_with(ltrim($line), '=?') ? '' : ' ';
                $unfolded[$last] .= $glue . trim($line);
            } else {
                $unfolded[] = $line;
            }
        }

        return $unfolded;
    }

    /**
     * Same as parse() but also splits Content-Type into its type and params.
     *
     * @param string|list<string> $content
     * @return array<string, mixed>
     */
    public static function parseWithContentType(string|array $content): array
    {
        $headers = self::parse($content);

        if (! empty($headers['Content-type'])) {
            $params = explode(';', $headers['Content-type']);
            $headers['Content-type'] = ['type' => strtolower(array_shift($params))];

            foreach ($params as $param) {
                // Boundaries may contain "=" (Exchange), so only split on the first one
                if (preg_match('/([^=.]*?)=(.*)/i', $param, $m)) {
                    $headers['Content-type'][strtolower(trim($m[1]))] = str_replace('"', '', $m[2]);
                }
            }
        }

        return $headers;
    }

    /**
     * Decodes RFC 2047 encoded words ("=?UTF-8?B?...?=").
     */
    public static function decode(string $value): string
    {
        if (strpos($value, '=?') === false) {
            return $value;
        }

        $decoded = iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return $decoded === false ? $value : $decoded;
    }
}
