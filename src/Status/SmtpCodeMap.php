<?php

namespace Xaamin\MailBounce\Status;

/**
 * Maps basic SMTP reply codes (RFC 5321) to enhanced status codes when a
 * server does not send one.
 */
final class SmtpCodeMap
{
    /**
     * @param array<int|string, string> $map
     */
    public function __construct(private array $map = [])
    {
    }

    public static function defaults(): self
    {
        return new self([
            '550' => '5.1.1',
            '551' => '5.1.1',
            '553' => '5.1.1',
            '554' => '5.1.1',
            '452' => '4.2.2',
            '552' => '4.2.2',
            '450' => '4.3.2',
            '421' => '4.3.2',
        ]);
    }

    public function add(string $smtpCode, string $status): self
    {
        $this->map[$smtpCode] = $status;

        return $this;
    }

    public function get(string $smtpCode): ?string
    {
        return $this->map[$smtpCode] ?? null;
    }

    /**
     * Codes the heuristic parser looks for (e.g. "550|551|...").
     *
     * @return list<string>
     */
    public function codes(): array
    {
        return array_map('strval', array_keys($this->map));
    }
}
