<?php

namespace Xaamin\MailBounce\Tests\Characterization;

use Xaamin\MailBounce\Analyzer;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Result\Recipient;
use Xaamin\MailBounce\Rules\Rules;

/**
 * Projects a Result onto the shape the original BounceHandler exposed, so
 * the snapshots frozen before the refactor keep guarding the behaviour.
 */
final class Capture
{
    /**
     * @return array<string, mixed>
     */
    public static function run(string $raw, ?Rules $rules = null): array
    {
        $result = (new Analyzer($rules ?? Rules::defaults()))->analyze($raw);
        $first = $result->first();

        return [
            'output' => array_map(fn (Recipient $r) => $r->toArray(), $result->recipients),
            'type' => match ($result->type) {
                MessageType::Bounce => 'bounce',
                MessageType::Complaint => 'fbl',
                default => false,
            },
            'action' => $first?->action->value ?? '',
            'status' => (string) $first?->status,
            'recipient' => $result->recipient(),
            'subject' => $result->subject,
            'feedbackType' => $result->feedbackType() ?? '',
            'feedback' => $result->feedback?->all() ?? [],
            'xHeaderBeacon1' => $result->beacon('header') ?? '',
            'webBeacon1' => $result->beacon('web'),
        ];
    }

    /**
     * Differences that are representation only: key order, absent vs empty
     * values, and PHP notices the old implementation emitted.
     *
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    public static function normalize(array $snapshot): array
    {
        unset($snapshot['warnings']);

        $snapshot['output'] = array_map(
            fn (array $row) => array_filter($row, fn ($value) => $value !== '' && $value !== null),
            $snapshot['output']
        );

        $snapshot['feedback'] = array_filter(
            $snapshot['feedback'],
            fn ($value) => $value !== '' && $value !== ['']
        );

        return self::sortKeys($snapshot);
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private static function sortKeys(array $data): array
    {
        ksort($data);

        return array_map(fn ($value) => is_array($value) ? self::sortKeys($value) : $value, $data);
    }
}
