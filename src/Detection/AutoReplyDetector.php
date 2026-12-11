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

        // RFC 3834 section 5 (AOL, Gmail, ...)
        if (stripos((string) $message->header('Auto-Submitted'), 'auto-replied') !== false) {
            return true;
        }

        return stripos((string) $message->header('Delivered-To'), 'autoresponder') !== false;
    }
}
