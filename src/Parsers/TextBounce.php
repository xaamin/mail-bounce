<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Status\StatusCode;
use Xaamin\MailBounce\Support\BounceText;
use Xaamin\MailBounce\Support\EmailAddress;

/**
 * @internal Shared by the parsers that read status codes from free text.
 */
final class TextBounce
{
    /**
     * Adds every failed address mentioned in $text with the status found
     * next to it.
     */
    public static function addRecipientsFrom(string $text, Message $message, Context $context, ResultBuilder $result): void
    {
        $result->type(MessageType::Bounce);

        foreach (BounceText::recipients($text, self::ownAddresses($message)) as $email) {
            self::addRecipient($context, $result, $email);
        }
    }

    public static function addRecipient(Context $context, ResultBuilder $result, string $email): void
    {
        $status = StatusCode::fromString($context->statusFromText($email));

        $result->addRecipient($email, $status, $status?->action());
    }

    /**
     * Addresses of the report itself: the daemon that sent it and the
     * original sender it is addressed to.
     *
     * @return list<string>
     */
    private static function ownAddresses(Message $message): array
    {
        $addresses = [];

        foreach (['From', 'To', 'Return-Path', 'Reply-To', 'Sender'] as $header) {
            array_push($addresses, ...EmailAddress::findAll($message->header($header)));
        }

        return $addresses;
    }
}
