<?php

namespace Xaamin\MailBounce\Detection;

use Xaamin\MailBounce\Rules\Rules;
use Xaamin\MailBounce\Support\EmailAddress;

/**
 * Reads the human readable text of a non-standard bounce and guesses the
 * status code for a recipient, starting at the line that mentions it.
 */
final class StatusTextMatcher
{
    public const UNKNOWN = '5.5.0';

    /**
     * @param list<string> $lines
     */
    public function __construct(
        private readonly Rules $rules,
        private readonly array $lines,
    ) {
    }

    public function find(string $recipient, int $from = 0): string
    {
        $count = count($this->lines);

        for ($i = $from; $i < $count; $i++) {
            $line = trim($this->lines[$i]);

            // The status is usually in the lines that follow the recipient
            if (stripos($line, $recipient) !== false) {
                $status = $this->find($recipient, $i + 1);

                if ($status) {
                    return $status;
                }
            }

            // End of the human readable part
            if (stripos($line, '------ This is a copy of the message') !== false) {
                break;
            }

            // Another address starts the section of a different recipient
            if (
                stripos($line, $recipient) === false
                && strpos($line, 'FROM:<') === false
                && EmailAddress::findAll($line) !== []
            ) {
                break;
            }

            $status = $this->matchLine($line);

            if ($status !== null) {
                return $status;
            }
        }

        return self::UNKNOWN;
    }

    private function matchLine(string $line): ?string
    {
        foreach ($this->rules->bounceTexts() as $pattern => $status) {
            if (preg_match("/{$pattern}/i", $line, $m)) {
                return $m[1] ?? $status;
            }
        }

        // RFC 1893 enhanced status code
        if (preg_match('/\W([245]\.[01234567]\.[0-9]{1,2})\W/', $line, $m)) {
            return $m[1];
        }

        // RFC 2821 reply code
        if (
            preg_match('/\]?: ([45][01257][012345]) /', $line, $m)
            || preg_match('/^([45][01257][012345]) (?:.*?)(?:denied|inactive|deactivated|rejected|disabled|unknown|no such|not (?:our|activated|a valid))+/i', $line, $m)
        ) {
            return $this->rules->smtpCodes()->get($m[1]);
        }

        return null;
    }
}
