<?php

namespace Xaamin\MailBounce\Status;

use Stringable;
use Xaamin\MailBounce\Enums\Action;

/**
 * Enhanced mail system status code (RFC 3463): class.subject.detail, e.g. 5.1.1.
 */
final class StatusCode implements Stringable
{
    public function __construct(
        public readonly int $class,
        public readonly int $subject,
        public readonly int $detail,
        private readonly ?string $raw = null,
    ) {
    }

    /**
     * Builds a status from an already isolated code ("5.1.1").
     */
    public static function fromString(?string $code): ?self
    {
        if ($code === null || ! preg_match('/^\s*([245])\.(\d{1,3})\.(\d{1,3})\s*$/', $code, $m)) {
            return null;
        }

        return new self((int) $m[1], (int) $m[2], (int) $m[3], trim($code));
    }

    /**
     * Finds a status code inside free text such as a DSN "Status:" field
     * ("5.1.1 (user unknown)") or a compact SMTP form ("511").
     */
    public static function extract(?string $text): ?self
    {
        if ($text === null) {
            return null;
        }

        if (preg_match('/([245]\.[01234567]\.\d{1,3})\s*(.*)/', $text, $m)) {
            return self::fromString($m[1]);
        }

        if (preg_match('/([245])([01234567])(\d{1,2})[\s\-]*(.*)/', $text, $m)) {
            return self::fromString($m[1] . '.' . $m[2] . '.' . $m[3]);
        }

        return null;
    }

    public function isSuccess(): bool
    {
        return $this->class === 2;
    }

    public function isTransient(): bool
    {
        return $this->class === 4;
    }

    public function isPermanent(): bool
    {
        return $this->class === 5;
    }

    /**
     * The action implied by the class digit.
     */
    public function action(): Action
    {
        return match ($this->class) {
            2 => Action::Success,
            4 => Action::Transient,
            default => Action::Failed,
        };
    }

    public function equals(self|string $other): bool
    {
        return (string) $this === (string) $other;
    }

    public function __toString(): string
    {
        return $this->raw ?? "{$this->class}.{$this->subject}.{$this->detail}";
    }
}
