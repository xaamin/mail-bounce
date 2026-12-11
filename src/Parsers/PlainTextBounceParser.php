<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;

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
        TextBounce::addRecipientsFrom($message->body(), $message, $context, $result);
    }
}
