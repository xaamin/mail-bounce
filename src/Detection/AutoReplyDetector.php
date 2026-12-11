<?php

namespace Xaamin\MailBounce\Detection;

use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Rules\Rules;

final class AutoReplyDetector
{
    public function __construct(private readonly Rules $rules)
    {
    }

    public function matches(Message $message): bool
    {
        $subject = $message->subject();

        foreach ($this->rules->autoReplySubjects() as $pattern) {
            if (preg_match("/{$pattern}/i", $subject)) {
                return true;
            }
        }

        // RFC 3834 section 5 (Gmail, AOL, ...) and RFC 5436 notifications
        if (preg_match('/auto-(replied|notified)/i', (string) $message->header('Auto-Submitted'))) {
            return true;
        }

        foreach (['Precedence', 'X-Precedence'] as $header) {
            if (stripos((string) $message->header($header), 'auto_reply') !== false) {
                return true;
            }
        }

        // Exchange, Zimbra, cPanel and others
        foreach (['X-Autoreply', 'X-Autorespond', 'X-Autoresponder', 'X-Vacation'] as $header) {
            if ($message->headers()->has($header)) {
                return true;
            }
        }

        return stripos((string) $message->header('Delivered-To'), 'autoresponder') !== false;
    }
}
