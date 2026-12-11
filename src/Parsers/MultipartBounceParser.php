<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;

/**
 * Bounces with MIME parts but no machine readable report: takes the
 * addresses mentioned in the first part.
 */
final class MultipartBounceParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        return $message->boundary() !== null && $context->looksLikeBounce();
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        TextBounce::addRecipientsFrom((string) $message->firstPart(), $message, $context, $result);
    }
}
