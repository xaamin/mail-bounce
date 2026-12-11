<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\Diagnostic;
use Xaamin\MailBounce\Result\Recipient;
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

            $status = StatusCode::extract($fields['Status'] ?? null);

            $result->addRecipient(
                $this->recipient($fields),
                $status,
                Action::fromValue($fields['Action'] ?? null) ?? $status?->action(),
                $diagnostic,
            );
        }

        $result->type($this->type($result));
    }

    /**
     * Bounce when any recipient failed; delayed or delivered when every
     * recipient was.
     */
    private function type(ResultBuilder $result): MessageType
    {
        $actions = array_map(fn (Recipient $r) => $r->action, $result->recipients());

        if ($actions === []) {
            return MessageType::Bounce;
        }

        $delivered = [Action::Delivered, Action::Relayed, Action::Expanded, Action::Success];

        if (array_diff(array_map(fn (?Action $a) => $a?->value, $actions), array_map(fn (Action $a) => $a->value, $delivered)) === []) {
            return MessageType::Delivered;
        }

        if (array_filter($actions, fn (?Action $a) => $a !== Action::Delayed) === []) {
            return MessageType::Delayed;
        }

        return MessageType::Bounce;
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
