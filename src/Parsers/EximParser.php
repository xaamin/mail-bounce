<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;

/**
 * Exim bounces, which list the failed addresses in X-Failed-Recipients.
 */
final class EximParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        return $message->headers()->has('X-Failed-Recipients');
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        foreach (explode(',', (string) $message->header('X-Failed-Recipients')) as $email) {
            TextBounce::addRecipient($context, $result, trim($email));
        }
    }
}
