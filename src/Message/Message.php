<?php

namespace Xaamin\MailBounce\Message;

use Xaamin\MailBounce\Support\Macroable;

/**
 * A raw email split into headers, body and, for multipart messages, the
 * three parts a report usually has: human readable text, machine readable
 * report (DSN / ARF) and the returned message.
 */
final class Message
{
    use Macroable;

    private ?Headers $firstPartHeaders = null;

    private ?DeliveryStatus $deliveryStatus = null;

    /**
     * @param array{first?: string, report?: string, returned?: string} $parts
     */
    private function __construct(
        private readonly string $raw,
        private readonly Headers $headers,
        private readonly string $body,
        private readonly array $parts,
    ) {
    }

    public static function fromString(string $raw): self
    {
        $raw = preg_replace("/(?<!\r)\n/", "\r\n", $raw) ?? $raw;

        if (strpos($raw, "\r\n\r\n") !== false) {
            [$head, $body] = explode("\r\n\r\n", $raw, 2);
        } else {
            $head = $raw;
            $body = '';
        }

        $headers = Headers::parse($head);

        return new self($raw, $headers, $body, self::splitParts($body, $headers->contentTypeParameter('boundary')));
    }

    /**
     * @return array{first?: string, report?: string, returned?: string}
     */
    private static function splitParts(string $body, ?string $boundary): array
    {
        if ($boundary === null || $boundary === '') {
            return [];
        }

        $chunks = explode($boundary, $body);

        $parts = [
            'first' => $chunks[1] ?? '',
            'report' => $chunks[2] ?? '',
        ];

        if (isset($chunks[3])) {
            $parts['returned'] = $chunks[3];
        }

        return $parts;
    }

    public function raw(): string
    {
        return $this->raw;
    }

    public function headers(): Headers
    {
        return $this->headers;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers->get($name, $default);
    }

    public function subject(): string
    {
        return $this->headers->subject();
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * @return list<string>
     */
    public function bodyLines(): array
    {
        return explode("\r\n", $this->body);
    }

    public function boundary(): ?string
    {
        $boundary = $this->headers->contentTypeParameter('boundary');

        return $boundary === '' ? null : $boundary;
    }

    public function isMultipart(): bool
    {
        return $this->parts !== [];
    }

    /**
     * Human readable part of a report (first MIME part).
     */
    public function firstPart(): ?string
    {
        return $this->parts['first'] ?? null;
    }

    /**
     * Machine readable part of a report (second MIME part).
     */
    public function reportPart(): ?string
    {
        return $this->parts['report'] ?? null;
    }

    /**
     * Returned original message or its headers (third MIME part).
     */
    public function returnedPart(): ?string
    {
        return $this->parts['returned'] ?? null;
    }

    public function firstPartHeaders(): Headers
    {
        return $this->firstPartHeaders ??= $this->isMultipart()
            ? Headers::parse((string) $this->firstPart())
            : new Headers();
    }

    /**
     * The machine readable part parsed as an RFC 3464 delivery status.
     */
    public function deliveryStatus(): DeliveryStatus
    {
        return $this->deliveryStatus ??= DeliveryStatus::parse((string) $this->reportPart());
    }
}
