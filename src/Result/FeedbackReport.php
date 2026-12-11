<?php

namespace Xaamin\MailBounce\Result;

use Xaamin\MailBounce\Message\HeaderParser;

/**
 * Fields of an abuse / feedback loop report (RFC 5965), keyed like
 * "Feedback-type", "Original-rcpt-to", "Source-ip".
 */
final class FeedbackReport
{
    /**
     * @param array<string, mixed> $fields
     */
    public function __construct(private readonly array $fields)
    {
    }

    public function get(string $field): ?string
    {
        $value = $this->fields[HeaderParser::key($field)] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * abuse, fraud, virus, not-spam, other...
     */
    public function feedbackType(): ?string
    {
        return $this->get('Feedback-Type');
    }

    public function userAgent(): ?string
    {
        return $this->get('User-Agent');
    }

    public function originalMailFrom(): ?string
    {
        return $this->get('Original-Mail-From');
    }

    public function originalRecipient(): ?string
    {
        return $this->get('Original-Rcpt-To');
    }

    public function receivedDate(): ?string
    {
        return $this->get('Received-Date');
    }

    public function sourceIp(): ?string
    {
        return $this->get('Source-IP');
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->fields;
    }
}
