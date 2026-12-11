<?php

namespace Xaamin\MailBounce\Result;

/**
 * DSN "Diagnostic-Code": the reply the remote server gave, e.g.
 * type "smtp" and text "550 5.1.1 User unknown".
 */
final class Diagnostic
{
    public function __construct(
        public readonly string $type,
        public readonly string $text,
    ) {
    }

    /**
     * @return array{type: string, text: string}
     */
    public function toArray(): array
    {
        return ['type' => $this->type, 'text' => $this->text];
    }
}
