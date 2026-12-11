<?php

namespace Xaamin\MailBounce\Status;

/**
 * Human readable meaning of a status code: its class (2/4/5) and its
 * subject.detail pair.
 */
final class StatusDescription
{
    /**
     * @param array{title: string, description: string}|null $class
     * @param array{title: string, description: string}|null $detail
     */
    public function __construct(
        public readonly string $code,
        public readonly ?array $class,
        public readonly ?array $detail,
    ) {
    }

    public function title(): ?string
    {
        return $this->detail['title'] ?? $this->class['title'] ?? null;
    }

    public function description(): ?string
    {
        return $this->detail['description'] ?? $this->class['description'] ?? null;
    }

    /**
     * @return array{code: array{title: string, description: string}|null, subcode: array{title: string, description: string}|string}
     */
    public function toArray(): array
    {
        $parts = explode('.', $this->code);

        return [
            'code' => $this->class,
            'subcode' => $this->detail ?? (($parts[1] ?? '') . '.' . ($parts[2] ?? '')),
        ];
    }
}
