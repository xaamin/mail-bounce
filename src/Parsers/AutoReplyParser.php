<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Support\EmailAddress;

/**
 * Automatic replies (RFC 3834), reported as a transient failure of the
 * address that answered.
 */
final class AutoReplyParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        return $context->looksLikeAutoReply();
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        $recipient = EmailAddress::stripBrackets($message->header('Return-Path', ''));

        $result->setRecipient(0, $recipient, '4.3.2', Action::Transient);

        if ($recipient === '') {
            foreach (EmailAddress::findAll($message->body()) as $index => $email) {
                $result->setRecipient($index, trim($email));
            }
        }
    }
}
