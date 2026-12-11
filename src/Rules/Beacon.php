<?php

namespace Xaamin\MailBounce\Rules;

use Xaamin\MailBounce\Message\HeaderParser;
use Xaamin\MailBounce\Message\Message;

/**
 * An identifier you planted in the messages you send (an X- header or a
 * tracking URL) so you can tell who a bounce or complaint belongs to.
 */
final class Beacon
{
    /**
     * @param string|null $header header to read, searched in the report headers and in its body
     * @param string|null $pattern full PCRE with delimiters matched against the body; capture group 1 is the value
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $header = null,
        public readonly ?string $pattern = null,
    ) {
    }

    public function find(Message $message): ?string
    {
        if ($this->header !== null) {
            $value = $message->header($this->header)
                ?? HeaderParser::parse($message->bodyLines())[HeaderParser::key($this->header)]
                ?? null;

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        if ($this->pattern !== null && preg_match($this->pattern, $message->body(), $m) && isset($m[1])) {
            return $m[1];
        }

        return null;
    }
}
