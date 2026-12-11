<?php

namespace Xaamin\MailBounce\Status;

use Xaamin\MailBounce\Status\Data\StatusCodes;

/**
 * Titles and descriptions for status classes (2, 4, 5) and subject.detail
 * pairs (1.1, 7.26, ...). Extendable at runtime.
 */
final class StatusCatalog
{
    /**
     * @param array<string, array{title: string, description: string}> $classes
     * @param array<string, array{title: string, description: string}> $details
     */
    public function __construct(
        private array $classes = [],
        private array $details = [],
    ) {
    }

    public static function defaults(): self
    {
        return new self(StatusCodes::classes(), StatusCodes::subjects());
    }

    /**
     * Registers or replaces a code. Accepts "5.7.26" or "7.26".
     */
    public function add(string $code, string $title, string $description = ''): self
    {
        $parts = explode('.', $code);
        $key = count($parts) === 3 ? $parts[1] . '.' . $parts[2] : $code;

        $this->details[$key] = ['title' => $title, 'description' => $description];

        return $this;
    }

    public function has(string $code): bool
    {
        $parts = explode('.', $code);

        return isset($this->details[($parts[1] ?? '') . '.' . ($parts[2] ?? '')]);
    }

    public function describe(StatusCode|string|null $code): StatusDescription
    {
        $code = (string) $code;
        $parts = explode('.', $code);

        return new StatusDescription(
            $code,
            $this->classes[$parts[0]] ?? null,
            $this->details[($parts[1] ?? '') . '.' . ($parts[2] ?? '')] ?? null,
        );
    }
}
