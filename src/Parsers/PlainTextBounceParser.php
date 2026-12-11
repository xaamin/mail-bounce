<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Support\EmailAddress;

/**
 * Last resort for bounces in plain text: every address in the body.
 */
final class PlainTextBounceParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        return $context->looksLikeBounce();
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        foreach (EmailAddress::findAll($message->body()) as $email) {
            TextBounce::addRecipient($context, $result, trim($email));
        }
    }
}
