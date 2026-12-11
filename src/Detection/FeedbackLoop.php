<?php

namespace Xaamin\MailBounce\Detection;

use Xaamin\MailBounce\Message\Message;

/**
 * Detects feedback loop reports: standard ARF (RFC 5965) and the legacy
 * Hotmail / Outlook.com format.
 */
final class FeedbackLoop
{
    private function __construct(
        public readonly bool $matches,
        public readonly bool $isHotmail = false,
        public readonly ?string $hotmailRecipient = null,
    ) {
    }

    public static function detect(Message $message): self
    {
        $headers = $message->headers();

        if (strpos((string) $headers->contentTypeParameter('report-type'), 'feedback-report') !== false) {
            return new self(true);
        }

        if (strpos((string) $headers->get('X-Loop'), 'scomp') !== false) {
            return new self(true);
        }

        foreach ([$headers, $message->firstPartHeaders()] as $block) {
            if ($block->has('X-HmXmrOriginalRecipient')) {
                return new self(true, true, $block->get('X-HmXmrOriginalRecipient'));
            }
        }

        return new self(false);
    }
}
