<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Support\EmailAddress;

/**
 * Automatic replies (RFC 3834): vacation and out of office messages and
 * auto-responders. The recipient is the address that answered.
 */
final class AutoReplyParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        return $context->looksLikeAutoReply();
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        $result->type(MessageType::AutoReply);

        foreach (['Return-Path', 'From', 'Sender'] as $header) {
            $address = EmailAddress::findAll($message->header($header))[0] ?? null;

            if ($address !== null) {
                $result->addRecipient($address, null, Action::AutoReply);

                return;
            }
        }

        $result->addRecipient('', null, Action::AutoReply);
    }
}
