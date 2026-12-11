<?php

namespace Xaamin\MailBounce\Detection;

use Xaamin\MailBounce\Rules\Rules;
use Xaamin\MailBounce\Support\EmailAddress;

/**
 * Reads the human readable text of a non-standard bounce and guesses the
 * status code for a recipient, starting at the lines that mention it.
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

    public function find(string $recipient): string
    {
        $mentions = array_keys(array_filter(
            $this->lines,
            fn (string $line) => stripos($line, $recipient) !== false
        ));

        // The status is on the line that mentions the recipient or right after it
        foreach ($mentions as $line) {
            $status = $this->scan($recipient, $line);

            if ($status !== null) {
                return $status;
            }
        }

        return ($mentions === [] ? $this->scan($recipient, 0) : null) ?? self::UNKNOWN;
    }

    /**
     * Matches lines from $from until a line mentions a different address,
     * which starts the section of another recipient.
     */
    private function scan(string $recipient, int $from): ?string
    {
        $count = count($this->lines);

        for ($i = $from; $i < $count; $i++) {
            $line = trim($this->lines[$i]);

            if (
                $i > $from
                && stripos($line, $recipient) === false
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

        return null;
    }

    private function matchLine(string $line): ?string
    {
        foreach ($this->rules->bounceTexts() as $pattern => $status) {
            if (preg_match("/{$pattern}/i", $line, $m)) {
                return $status === 'x' ? ($m[1] ?? null) : $status;
            }
        }

        // RFC 1893 enhanced status code
        if (preg_match('/(?:^|\W)([245]\.[01234567]\.[0-9]{1,3})(?:\W|$)/', $line, $m)) {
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
