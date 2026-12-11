<?php

namespace Xaamin\MailBounce\Support;

/**
 * @internal Helpers for the human readable text of non-standard bounces.
 */
final class BounceText
{
    /**
     * Lines that introduce the copy of the original message. Everything
     * after them describes the original email, not the failure.
     */
    private const COPY_MARKERS = '/^\s*-*\s*('
        . 'This is a copy of the message'
        . '|Below this line is a copy of the message'
        . '|Original message follows'
        . '|Original message'
        . '|Forwarded message'
        . '|The original message (headers )?(was|were|are|is) (included|attached|below)'
        . '|Return-path:'
        . ')/i';

    /**
     * The part of the text before the copy of the original message.
     */
    public static function withoutOriginalMessage(string $text): string
    {
        $lines = explode("\r\n", $text);

        foreach ($lines as $index => $line) {
            if ($index > 0 && preg_match(self::COPY_MARKERS, $line)) {
                return implode("\r\n", array_slice($lines, 0, $index));
            }
        }

        return $text;
    }

    /**
     * Addresses that failed according to the text: unique, in order, and
     * without the addresses of the report itself (sender, daemon).
     *
     * @param list<string> $exclude
     * @return list<string>
     */
    public static function recipients(string $text, array $exclude = []): array
    {
        $exclude = array_map('strtolower', $exclude);
        $found = [];

        foreach (EmailAddress::findAll(self::withoutOriginalMessage($text)) as $email) {
            $key = strtolower(trim($email));

            if (! in_array($key, $exclude, true) && ! isset($found[$key])) {
                $found[$key] = trim($email);
            }
        }

        return array_values($found);
    }
}
