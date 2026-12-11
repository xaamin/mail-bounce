<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Support\EmailAddress;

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
        $result->type(MessageType::Bounce);

        // Repeated headers are joined with "|"; each one lists up to 50 addresses
        $emails = preg_split('/[,|]/', (string) $message->header('X-Failed-Recipients')) ?: [];

        foreach (array_unique(array_filter(array_map('trim', $emails))) as $email) {
            TextBounce::addRecipient($context, $result, EmailAddress::stripBrackets($email));
        }
    }
}
