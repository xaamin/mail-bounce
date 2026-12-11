<?php

namespace Xaamin\MailBounce\Tests\Characterization;

use Xaamin\MailBounce\BounceHandler;

/**
 * Captures everything observable after parsing an email with the legacy
 * BounceHandler, so a refactor can prove it behaves the same way.
 */
final class Capture
{
    /**
     * @return array<string, mixed>
     */
    public static function run(string $raw, ?BounceHandler $handler = null): array
    {
        $handler ??= new BounceHandler();
        $warnings = [];

        set_error_handler(function (int $level, string $message) use (&$warnings) {
            $warnings[] = $message;

            return true;
        });

        try {
            $output = $handler->parse($raw);
        } finally {
            restore_error_handler();
        }

        $state = (fn () => [
            'type' => $this->type,
            'action' => $this->action,
            'status' => $this->status,
            'recipient' => $this->recipient,
            'subject' => $this->subject,
            'feedbackType' => $this->feedbackType,
            'feedback' => $this->flbs,
            'xHeaderBeacon1' => $this->xHeaderBeacon1,
            'webBeacon1' => $this->webBeacon1 ?? null,
        ])->call($handler);

        return ['output' => $output] + $state + ['warnings' => array_values(array_unique($warnings))];
    }
}
