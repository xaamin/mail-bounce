<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Status\StatusCode;

/**
 * @internal Shared by the parsers that read status codes from free text.
 */
final class TextBounce
{
    public static function addRecipient(Context $context, ResultBuilder $result, string $email): void
    {
        $status = StatusCode::fromString($context->statusFromText($email));

        $result->addRecipient($email, $status, $status?->action());
    }
}
