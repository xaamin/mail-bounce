<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;

/**
 * Vacation / out of office replies, recognised by their subject.
 */
final class VacationParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        return (bool) preg_match('/auto.{0,20}reply|vacation|(out|away|on holiday).*office/i', $message->subject());
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        $result->addRecipient('', null, Action::AutoReply);
    }
}
