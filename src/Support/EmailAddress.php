<?php

namespace Xaamin\MailBounce\Support;

/**
 * @internal
 */
final class EmailAddress
{
    private const PATTERN = '/(?:[a-z0-9!#$%&\'*+\/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&\'*+\/=?^_`{|}~-]+)*|"(?:[\x01-\x08\x0b\x0c\x0e-\x1f\x21\x23-\x5b\x5d-\x7f]|\\[\x01-\x09\x0b\x0c\x0e-\x7f])*")@(?:(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?|\[(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?|[a-z0-9-]*[a-z0-9]:(?:[\x01-\x08\x0b\x0c\x0e-\x1f\x21-\x5a\x53-\x7f]|\\[\x01-\x09\x0b\x0c\x0e-\x7f])+)\])/i';

    /**
     * Every email address found in the text, in order of appearance.
     *
     * @return list<string>
     */
    public static function findAll(?string $text): array
    {
        if ($text === null || $text === '') {
            return [];
        }

        preg_match_all(self::PATTERN, $text, $matches);

        return $matches[0];
    }

    public static function stripBrackets(?string $address): string
    {
        return str_replace(['<', '>'], '', (string) $address);
    }
}
