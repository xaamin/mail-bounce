<?php

namespace Xaamin\MailBounce\Message;

use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Status\StatusCode;

/**
 * Machine readable delivery status notification (RFC 3464): a MIME header,
 * per-message fields and one block of fields per recipient.
 */
final class DeliveryStatus
{
    /**
     * @param array<string, mixed> $mimeHeader
     * @param array<string, mixed> $perMessage
     * @param list<array<string, mixed>> $perRecipient
     */
    public function __construct(
        public readonly array $mimeHeader,
        public readonly array $perMessage,
        public readonly array $perRecipient,
    ) {
    }

    public static function parse(string $part): self
    {
        $blocks = explode("\r\n\r\n", $part);
        $mimeHeader = '';
        $perMessage = '';
        $perRecipient = [];

        foreach ($blocks as $i => $block) {
            $block = trim($block);

            if ($i === 0) {
                $mimeHeader = $block;
            } elseif ($i === 1 && ! preg_match('/(Final|Original)-Recipient/', $block)) {
                // Some MTAs omit the per-message block, so the second block is
                // already a recipient when it has a *-Recipient field
                $perMessage = $block;
            } elseif ($block !== '--') {
                $perRecipient[] = $block;
            }
        }

        $perMessage = HeaderParser::parse($perMessage);

        foreach (['X-postfix-sender', 'Reporting-mta'] as $field) {
            if (! empty($perMessage[$field])) {
                $perMessage[$field] = self::typedValue($perMessage[$field]);
            }
        }

        return new self(
            HeaderParser::parse($mimeHeader),
            $perMessage,
            array_map(fn (string $block) => self::parseRecipient($block), $perRecipient),
        );
    }

    public function contentType(): ?string
    {
        $type = $this->mimeHeader['Content-type'] ?? null;

        return is_string($type) ? $type : null;
    }

    public function isDeliveryStatus(): bool
    {
        return $this->contentType() === 'message/delivery-status';
    }

    /**
     * @return array<string, mixed>
     */
    private static function parseRecipient(string $block): array
    {
        $fields = HeaderParser::parse(explode("\r\n", $block));

        if (isset($fields['Final-recipient'])) {
            $fields['Final-recipient'] = self::finalRecipient(explode(';', $fields['Final-recipient']));
        }

        if (isset($fields['Original-recipient'])) {
            $parts = explode(';', $fields['Original-recipient']);

            $fields['Original-recipient'] = count($parts) > 1
                ? ['type' => trim($parts[0]), 'addr' => trim($parts[1])]
                : ['type' => '', 'addr' => trim($parts[0])];
        }

        if (isset($fields['Diagnostic-code'])) {
            $fields['Diagnostic-code'] = self::diagnostic($fields['Diagnostic-code']);

            // Plenty of servers report a permanent status with a temporary
            // diagnostic; trust the diagnostic and assert a generic transient failure
            $diagnosticStatus = StatusCode::extract(self::diagnosticStatus($fields['Diagnostic-code']['text']));

            if (
                $diagnosticStatus?->action() === Action::Transient
                && stripos((string) ($fields['Action'] ?? ''), 'failed') !== false
            ) {
                $fields['Action'] = 'transient';
                $fields['Status'] = '4.3.0';
            }
        }

        return $fields;
    }

    /**
     * "Diagnostic-Code: diagnostic-type; diagnostic", the type is optional in the wild.
     *
     * @return array{type: string, text: string}
     */
    private static function diagnostic(string $value): array
    {
        if (preg_match('/^\s*([\w-]+)\s*;\s*(.*)$/s', $value, $m)) {
            return ['type' => $m[1], 'text' => trim($m[2])];
        }

        return ['type' => '', 'text' => trim($value)];
    }

    private static function diagnosticStatus(string $text): ?string
    {
        if (preg_match('/(\d\.\d\.\d)\s/', $text, $m) || preg_match('/(\d\d\d)[\s\-]/', $text, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * @return array{type: string, addr: string}
     */
    private static function typedValue(string $value): array
    {
        $parts = explode(';', $value, 2);

        return count($parts) === 2
            ? ['type' => trim($parts[0]), 'addr' => trim($parts[1])]
            : ['type' => '', 'addr' => trim($parts[0])];
    }

    /**
     * "Final-Recipient: address-type; generic-address"
     *
     * @param list<string> $parts
     * @return array{type: string, addr: string}
     */
    private static function finalRecipient(array $parts): array
    {
        if (strpos($parts[0], '@') !== false) {
            return [
                'type' => ! empty($parts[1]) ? trim($parts[1]) : 'unknown',
                'addr' => trim(str_replace(['<', '>'], '', $parts[0])),
            ];
        }

        return [
            'type' => trim($parts[0]),
            'addr' => trim(str_replace(['<', '>'], '', $parts[1] ?? '')),
        ];
    }
}
