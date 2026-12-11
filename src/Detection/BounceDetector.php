<?php

namespace Xaamin\MailBounce\Detection;

use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Rules\Rules;
use Xaamin\MailBounce\Support\EmailAddress;

final class BounceDetector
{
    public function __construct(private readonly Rules $rules)
    {
    }

    public function matches(Message $message): bool
    {
        $subject = $message->subject();

        foreach ($this->rules->bounceSubjects() as $pattern) {
            if (preg_match("/^{$pattern}/i", $subject)) {
                return true;
            }
        }

        if (
            $message->headers()->contentTypeParameter('report-type') === 'delivery-status'
            || $message->headers()->has('X-Failed-Recipients')
        ) {
            return true;
        }

        $from = EmailAddress::findAll($message->header('From'));

        return $from !== [] && preg_match('/^(postmaster|mailer-daemon)\@?/i', $from[0]) === 1;
    }
}
