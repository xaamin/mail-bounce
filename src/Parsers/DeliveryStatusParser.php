<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\Diagnostic;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Status\StatusCode;
use Xaamin\MailBounce\Support\EmailAddress;

/**
 * Standard delivery status notifications (RFC 3464), also when servers
 * send them as multipart/mixed.
 */
final class DeliveryStatusParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        $headers = $message->headers();
        $type = $headers->contentType();

        if (
            $headers->contentTypeParameter('boundary') === null
            || ($type !== 'multipart/report' && $type !== 'multipart/mixed')
            || ($type === 'multipart/report' && $headers->contentTypeParameter('report-type') !== 'delivery-status')
            || ! $message->isMultipart()
        ) {
            return false;
        }

        return $message->deliveryStatus()->isDeliveryStatus();
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        foreach ($message->deliveryStatus()->perRecipient as $fields) {
            $diagnostic = isset($fields['Diagnostic-code'])
                ? new Diagnostic($fields['Diagnostic-code']['type'], $fields['Diagnostic-code']['text'])
                : null;

            $result->addRecipient(
                $this->recipient($fields),
                StatusCode::extract($fields['Status'] ?? null),
                $fields['Action'] ?? null,
                $diagnostic,
            );
        }
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function recipient(array $fields): string
    {
        foreach (['Original-recipient', 'Final-recipient'] as $field) {
            if (isset($fields[$field]) && $fields[$field]['addr'] !== '') {
                return EmailAddress::stripBrackets($fields[$field]['addr']);
            }
        }

        return '';
    }
}
