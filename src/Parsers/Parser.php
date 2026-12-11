<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;

/**
 * Handles one kind of message. Parsers run in order and the first one that
 * supports the message fills the result.
 */
interface Parser
{
    public function supports(Message $message, Context $context): bool;

    public function parse(Message $message, Context $context, ResultBuilder $result): void;
}
